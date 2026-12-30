(function (root, factory) {
    if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.OtaZipSplitter = factory();
    }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    var EOCD_SIG = 0x06054b50;
    var ZIP64_LOCATOR_SIG = 0x07064b50;
    var ZIP64_EOCD_SIG = 0x06064b50;
    var CD_SIG = 0x02014b50;
    var LFH_SIG = 0x04034b50;

    var DEFAULT_CHUNK_SIZE_BYTES = Math.floor(2.5 * 1024 * 1024);
    var DEFAULT_MAX_BATCH_COMP_BYTES = Math.floor(3.5 * 1024 * 1024);
    var DEFAULT_MAX_BATCH_UNCOMP_BYTES = 15 * 1024 * 1024;
    var DEFAULT_MAX_FILES_PER_BATCH = 60;

    var SELF_UPDATE_PATHS = {
        'application/controllers/mapos.php': 1,
        'application/libraries/zip_updater.php': 2,
        'application/views/mapos/configurar.php': 3,
        'assets/js/ota-zip-splitter.js': 4
    };

    var utf8Encoder = typeof TextEncoder !== 'undefined' ? new TextEncoder() : null;
    var utf8StrictDecoder = typeof TextDecoder !== 'undefined'
        ? (function () {
            try {
                return new TextDecoder('utf-8', { fatal: true });
            } catch (e) {
                return null;
            }
        }())
        : null;
    var utf8LooseDecoder = typeof TextDecoder !== 'undefined' ? new TextDecoder('utf-8') : null;
    var latin1Decoder = typeof TextDecoder !== 'undefined'
        ? (function () {
            try {
                return new TextDecoder('iso-8859-1');
            } catch (e) {
                return null;
            }
        }())
        : null;

    function encodeUtf8(str) {
        if (utf8Encoder) {
            return utf8Encoder.encode(str);
        }
        var utf8 = unescape(encodeURIComponent(str));
        var arr = new Uint8Array(utf8.length);
        for (var i = 0; i < utf8.length; i++) {
            arr[i] = utf8.charCodeAt(i);
        }
        return arr;
    }

    function decodeBytes(bytes, isUtf8) {
        if (isUtf8 && utf8LooseDecoder) {
            return utf8LooseDecoder.decode(bytes);
        }
        if (utf8StrictDecoder) {
            try {
                return utf8StrictDecoder.decode(bytes);
            } catch (e) {
                // fallback para CP437 / Latin1
            }
        }
        if (latin1Decoder) {
            return latin1Decoder.decode(bytes);
        }
        var out = '';
        for (var i = 0; i < bytes.length; i++) {
            out += String.fromCharCode(bytes[i]);
        }
        return out;
    }

    function readUint64LE(dv, offset) {
        var lo = dv.getUint32(offset, true);
        var hi = dv.getUint32(offset + 4, true);
        return (hi * 4294967296) + lo;
    }

    function readBlobSlice(blob, start, end) {
        var slice = blob.slice(start, end);
        if (typeof slice.arrayBuffer === 'function') {
            return slice.arrayBuffer().then(function (buf) {
                return new Uint8Array(buf);
            });
        }
        return new Promise(function (resolve, reject) {
            if (typeof FileReader === 'undefined') {
                reject(new Error('Navegador sem suporte a leitura de arquivos binários.'));
                return;
            }
            var reader = new FileReader();
            reader.onload = function () {
                resolve(new Uint8Array(reader.result));
            };
            reader.onerror = function () {
                reject(reader.error || new Error('Falha ao ler trecho do arquivo ZIP.'));
            };
            reader.readAsArrayBuffer(slice);
        });
    }

    function normalizeEntryName(name) {
        var clean = String(name || '').replace(/\\/g, '/');
        while (clean.indexOf('./') === 0 || clean.indexOf('/') === 0) {
            if (clean.indexOf('./') === 0) {
                clean = clean.slice(2);
            } else {
                clean = clean.slice(1);
            }
        }
        return clean;
    }

    function isJunkEntry(normalized) {
        var lower = normalized.toLowerCase();
        if (lower.indexOf('__macosx/') === 0 || lower.indexOf('/__macosx/') !== -1) {
            return true;
        }
        var slashIdx = lower.lastIndexOf('/');
        var base = slashIdx === -1 ? lower : lower.slice(slashIdx + 1);
        return base === '.ds_store' || base === 'thumbs.db';
    }

    function isUnsafeRelativePath(relPath) {
        if (relPath.indexOf('\0') !== -1 || /^[a-zA-Z]:/.test(relPath)) {
            return true;
        }
        var parts = relPath.split('/');
        for (var i = 0; i < parts.length; i++) {
            if (parts[i] === '' || parts[i] === '.' || parts[i] === '..') {
                return true;
            }
        }
        return false;
    }

    function isAlwaysIgnoredPath(relPath) {
        var lower = relPath.toLowerCase();
        if (lower === '.git' || lower.indexOf('.git/') === 0 || lower.indexOf('/.git/') !== -1) {
            return true;
        }
        if (lower.indexOf('__macosx/') === 0 || lower.indexOf('/__macosx/') !== -1) {
            return true;
        }
        var slashIdx = lower.lastIndexOf('/');
        var base = slashIdx === -1 ? lower : lower.slice(slashIdx + 1);
        if (base === '.ds_store' || base === 'thumbs.db' || base.indexOf('.ota_tmp_') !== -1) {
            return true;
        }
        if (/^application\/logs\/log-.*\.php$/i.test(lower)) {
            return true;
        }
        if (lower.indexOf('ci_sessions/') === 0) {
            return true;
        }
        if (lower === 'banco.sql') {
            return true;
        }
        return false;
    }

    function shouldPreservePath(relPath, opts) {
        var lower = relPath.toLowerCase();

        if (opts.preservar_sql_env) {
            if (lower === 'application/config/database.php' || lower === 'application/.multilojas.json') {
                return true;
            }
            if (/^application\/\.env(\..*)?$/i.test(lower) && lower !== 'application/.env.example') {
                return true;
            }
        }

        if (opts.preservar_assets_total) {
            if (lower.indexOf('assets/') === 0) {
                return true;
            }
        } else if (opts.preservar_assets_midias) {
            if (
                lower.indexOf('assets/uploads/') === 0 ||
                lower.indexOf('assets/anexos/') === 0 ||
                lower.indexOf('assets/arquivos/') === 0 ||
                lower.indexOf('assets/userimage/') === 0
            ) {
                return true;
            }
        }

        if (opts.preservar_htaccess) {
            if (lower === '.htaccess' || lower === 'application/.htaccess') {
                return true;
            }
        }

        return false;
    }

    function detectHtdocsPrefix(entries) {
        var wrappers = {};
        var wrapperKeys = [];
        for (var i = 0; i < entries.length; i++) {
            var norm = entries[i].normalized;
            if (!norm || isJunkEntry(norm)) {
                continue;
            }
            var mDirect = /^(htdocs)\/(.*)$/i.exec(norm);
            if (mDirect) {
                return mDirect[1] + '/';
            }
            var mWrap = /^([^\/]+\/htdocs)\/(.*)$/i.exec(norm);
            if (mWrap) {
                var key = mWrap[1].toLowerCase();
                if (!Object.prototype.hasOwnProperty.call(wrappers, key)) {
                    wrappers[key] = mWrap[1] + '/';
                    wrapperKeys.push(key);
                }
            }
        }
        if (wrapperKeys.length === 1) {
            return wrappers[wrapperKeys[0]];
        }
        return null;
    }

    function parseZip64ExtraField(extraBytes, compSize, uncompSize, localHeaderOffset) {
        var out = {
            compSize: compSize,
            uncompSize: uncompSize,
            localHeaderOffset: localHeaderOffset
        };
        var dv = new DataView(extraBytes.buffer, extraBytes.byteOffset, extraBytes.byteLength);
        var pos = 0;
        while (pos + 4 <= extraBytes.length) {
            var headerId = dv.getUint16(pos, true);
            var dataSize = dv.getUint16(pos + 2, true);
            pos += 4;
            if (pos + dataSize > extraBytes.length) {
                break;
            }
            if (headerId === 0x0001) {
                var p = pos;
                if (uncompSize === 0xFFFFFFFF && p + 8 <= pos + dataSize) {
                    out.uncompSize = readUint64LE(dv, p);
                    p += 8;
                }
                if (compSize === 0xFFFFFFFF && p + 8 <= pos + dataSize) {
                    out.compSize = readUint64LE(dv, p);
                    p += 8;
                }
                if (localHeaderOffset === 0xFFFFFFFF && p + 8 <= pos + dataSize) {
                    out.localHeaderOffset = readUint64LE(dv, p);
                    p += 8;
                }
                break;
            }
            pos += dataSize;
        }
        return out;
    }

    function locateCentralDirectory(file) {
        var fileSize = file.size;
        if (fileSize < 22) {
            return Promise.reject(new Error('O arquivo selecionado é muito pequeno para ser um ZIP válido.'));
        }
        var tailSize = Math.min(fileSize, 65557);
        var tailOffset = fileSize - tailSize;

        return readBlobSlice(file, tailOffset, fileSize).then(function (tail) {
            var dv = new DataView(tail.buffer, tail.byteOffset, tail.byteLength);
            var eocdLocalPos = -1;
            for (var i = tail.length - 22; i >= 0; i--) {
                if (dv.getUint32(i, true) === EOCD_SIG) {
                    var commentLen = dv.getUint16(i + 20, true);
                    if (i + 22 + commentLen === tail.length) {
                        eocdLocalPos = i;
                        break;
                    }
                }
            }

            if (eocdLocalPos === -1) {
                throw new Error('Cabeçalho central do ZIP não encontrado. Verifique se o arquivo .zip está íntegro.');
            }

            var diskNum = dv.getUint16(eocdLocalPos + 4, true);
            var cdDisk = dv.getUint16(eocdLocalPos + 6, true);
            if (diskNum !== 0 || cdDisk !== 0) {
                throw new Error('Arquivos ZIP divididos em múltiplos volumes não são suportados.');
            }

            var cdEntries = dv.getUint16(eocdLocalPos + 10, true);
            var cdSize = dv.getUint32(eocdLocalPos + 12, true);
            var cdOffset = dv.getUint32(eocdLocalPos + 16, true);
            var eocdAbsPos = tailOffset + eocdLocalPos;

            var needsZip64 = (cdEntries === 0xFFFF || cdSize === 0xFFFFFFFF || cdOffset === 0xFFFFFFFF);
            if (!needsZip64) {
                return {
                    cdEntries: cdEntries,
                    cdSize: cdSize,
                    cdOffset: cdOffset
                };
            }

            if (eocdAbsPos < 20) {
                throw new Error('Metadados ZIP64 incompletos.');
            }

            return readBlobSlice(file, eocdAbsPos - 20, eocdAbsPos).then(function (locBytes) {
                var locDv = new DataView(locBytes.buffer, locBytes.byteOffset, locBytes.byteLength);
                if (locDv.getUint32(0, true) !== ZIP64_LOCATOR_SIG) {
                    throw new Error('Localizador ZIP64 não encontrado no arquivo.');
                }
                var z64Offset = readUint64LE(locDv, 8);
                return readBlobSlice(file, z64Offset, z64Offset + 56).then(function (z64Bytes) {
                    var z64Dv = new DataView(z64Bytes.buffer, z64Bytes.byteOffset, z64Bytes.byteLength);
                    if (z64Dv.getUint32(0, true) !== ZIP64_EOCD_SIG) {
                        throw new Error('Registro ZIP64 inválido.');
                    }
                    return {
                        cdEntries: readUint64LE(z64Dv, 32),
                        cdSize: readUint64LE(z64Dv, 40),
                        cdOffset: readUint64LE(z64Dv, 48)
                    };
                });
            });
        });
    }

    function parseCentralDirectoryEntries(file, cdMeta) {
        if (cdMeta.cdOffset + cdMeta.cdSize > file.size) {
            return Promise.reject(new Error('Central Directory do ZIP fora dos limites do arquivo.'));
        }

        return readBlobSlice(file, cdMeta.cdOffset, cdMeta.cdOffset + cdMeta.cdSize).then(function (cdBytes) {
            var dv = new DataView(cdBytes.buffer, cdBytes.byteOffset, cdBytes.byteLength);
            var entries = [];
            var pos = 0;

            for (var idx = 0; idx < cdMeta.cdEntries; idx++) {
                if (pos + 46 > cdBytes.length) {
                    throw new Error('Central Directory do ZIP truncado.');
                }
                var sig = dv.getUint32(pos, true);
                if (sig !== CD_SIG) {
                    throw new Error('Assinatura inválida no Central Directory do ZIP.');
                }

                var versionMadeBy = dv.getUint16(pos + 4, true);
                var versionNeeded = dv.getUint16(pos + 6, true);
                var flags = dv.getUint16(pos + 8, true);
                var method = dv.getUint16(pos + 10, true);
                var modTime = dv.getUint16(pos + 12, true);
                var modDate = dv.getUint16(pos + 14, true);
                var crc32 = dv.getUint32(pos + 16, true);
                var compSize = dv.getUint32(pos + 20, true);
                var uncompSize = dv.getUint32(pos + 24, true);
                var nameLen = dv.getUint16(pos + 28, true);
                var extraLen = dv.getUint16(pos + 30, true);
                var commentLen = dv.getUint16(pos + 32, true);
                var externalAttr = dv.getUint32(pos + 38, true);
                var localHeaderOffset = dv.getUint32(pos + 42, true);

                var headerEnd = pos + 46 + nameLen + extraLen + commentLen;
                if (headerEnd > cdBytes.length) {
                    throw new Error('Entrada do Central Directory fora dos limites.');
                }

                var nameBytes = cdBytes.subarray(pos + 46, pos + 46 + nameLen);
                var rawName = decodeBytes(nameBytes, (flags & 0x0800) !== 0);
                var normalized = normalizeEntryName(rawName);

                if (extraLen > 0 && (compSize === 0xFFFFFFFF || uncompSize === 0xFFFFFFFF || localHeaderOffset === 0xFFFFFFFF)) {
                    var extraBytes = cdBytes.subarray(pos + 46 + nameLen, pos + 46 + nameLen + extraLen);
                    var z64 = parseZip64ExtraField(extraBytes, compSize, uncompSize, localHeaderOffset);
                    compSize = z64.compSize;
                    uncompSize = z64.uncompSize;
                    localHeaderOffset = z64.localHeaderOffset;
                }

                var opsys = (versionMadeBy >> 8) & 0xFF;
                var unixMode = ((externalAttr >>> 16) & 0xF000);
                var isSymlink = (opsys === 3 && unixMode === 0xA000);

                entries.push({
                    rawName: rawName,
                    normalized: normalized,
                    versionMadeBy: versionMadeBy,
                    versionNeeded: versionNeeded,
                    flags: flags,
                    method: method,
                    modTime: modTime,
                    modDate: modDate,
                    crc32: crc32,
                    compSize: compSize,
                    uncompSize: uncompSize,
                    externalAttr: externalAttr,
                    localHeaderOffset: localHeaderOffset,
                    isSymlink: isSymlink,
                    isEncrypted: (flags & 0x0001) !== 0
                });

                pos = headerEnd;
            }

            return entries;
        });
    }

    function readRawEntries(file) {
        return locateCentralDirectory(file).then(function (cdMeta) {
            return parseCentralDirectoryEntries(file, cdMeta);
        });
    }

    function classifyEntries(rawEntries, options) {
        var opts = {
            preservar_sql_env: options && Object.prototype.hasOwnProperty.call(options, 'preservar_sql_env') ? Boolean(options.preservar_sql_env) : true,
            preservar_assets_midias: options && Object.prototype.hasOwnProperty.call(options, 'preservar_assets_midias') ? Boolean(options.preservar_assets_midias) : true,
            preservar_assets_total: Boolean(options && options.preservar_assets_total),
            preservar_htaccess: options && Object.prototype.hasOwnProperty.call(options, 'preservar_htaccess') ? Boolean(options.preservar_htaccess) : true
        };

        var prefix = detectHtdocsPrefix(rawEntries);
        if (!prefix) {
            throw new Error('Estrutura inválida: o arquivo ZIP deve conter a pasta htdocs/ com os arquivos da atualização.');
        }

        var prefixLower = prefix.toLowerCase();
        var prefixLen = prefix.length;

        var toUpload = [];
        var preserved = [];
        var ignoredCount = 0;
        var totalValidInZip = 0;
        var totalCompBytes = 0;
        var totalUncompBytes = 0;

        for (var i = 0; i < rawEntries.length; i++) {
            var e = rawEntries[i];
            var norm = e.normalized;
            if (!norm || norm.charAt(norm.length - 1) === '/') {
                continue;
            }
            if (isJunkEntry(norm)) {
                ignoredCount++;
                continue;
            }
            if (norm.toLowerCase().indexOf(prefixLower) !== 0) {
                ignoredCount++;
                continue;
            }

            var relPath = norm.slice(prefixLen).replace(/^\/+/, '');
            if (!relPath) {
                continue;
            }

            if (isUnsafeRelativePath(relPath) || e.isSymlink || e.isEncrypted) {
                ignoredCount++;
                continue;
            }

            if (isAlwaysIgnoredPath(relPath)) {
                ignoredCount++;
                continue;
            }

            totalValidInZip++;

            if (shouldPreservePath(relPath, opts)) {
                preserved.push(relPath);
                continue;
            }

            totalCompBytes += e.compSize;
            totalUncompBytes += e.uncompSize;
            toUpload.push({
                entry: e,
                relPath: relPath
            });
        }

        return {
            prefix: prefix,
            totalValidInZip: totalValidInZip,
            toUpload: toUpload,
            preserved: preserved,
            ignoredCount: ignoredCount,
            totalCompBytes: totalCompBytes,
            totalUncompBytes: totalUncompBytes
        };
    }

    function inspectZip(file, options) {
        return readRawEntries(file).then(function (rawEntries) {
            return classifyEntries(rawEntries, options);
        });
    }

    function createBatches(toUpload, config) {
        var serverMaxBytes = (config && config.serverMaxBytes > 0) ? config.serverMaxBytes : 0;
        var autoCompLimit = serverMaxBytes > 0
            ? Math.max(512 * 1024, Math.min(DEFAULT_MAX_BATCH_COMP_BYTES, Math.floor(serverMaxBytes * 0.55)))
            : DEFAULT_MAX_BATCH_COMP_BYTES;

        var maxBatchCompBytes = (config && config.maxBatchCompBytes > 0) ? config.maxBatchCompBytes : autoCompLimit;
        var maxBatchUncompBytes = (config && config.maxBatchUncompBytes > 0) ? config.maxBatchUncompBytes : DEFAULT_MAX_BATCH_UNCOMP_BYTES;
        var maxFilesPerBatch = (config && config.maxFilesPerBatch > 0) ? config.maxFilesPerBatch : DEFAULT_MAX_FILES_PER_BATCH;
        var chunkSizeBytes = (config && config.chunkSizeBytes > 0)
            ? config.chunkSizeBytes
            : Math.max(512 * 1024, Math.min(DEFAULT_CHUNK_SIZE_BYTES, maxBatchCompBytes));

        var normalItems = [];
        var selfUpdateItems = [];

        for (var i = 0; i < toUpload.length; i++) {
            var item = toUpload[i];
            var lower = item.relPath.toLowerCase();
            if (Object.prototype.hasOwnProperty.call(SELF_UPDATE_PATHS, lower)) {
                selfUpdateItems.push(item);
            } else {
                normalItems.push(item);
            }
        }

        selfUpdateItems.sort(function (a, b) {
            return (SELF_UPDATE_PATHS[a.relPath.toLowerCase()] || 99) - (SELF_UPDATE_PATHS[b.relPath.toLowerCase()] || 99);
        });

        var ordered = normalItems.concat(selfUpdateItems);
        var batches = [];
        var current = [];
        var curComp = 0;
        var curUncomp = 0;
        var totalRequests = 0;

        for (var k = 0; k < ordered.length; k++) {
            var it = ordered[k];
            var cSize = it.entry.compSize;
            var uSize = it.entry.uncompSize;

            if ((cSize + 2048) > maxBatchCompBytes) {
                if (current.length > 0) {
                    batches.push({
                        items: current,
                        compBytes: curComp,
                        uncompBytes: curUncomp,
                        isChunkedFile: false,
                        chunkTotal: 1
                    });
                    totalRequests += 1;
                    current = [];
                    curComp = 0;
                    curUncomp = 0;
                }

                var estimatedZipSize = cSize + 512 + (encodeUtf8('htdocs/' + it.relPath).length * 2);
                var cTotal = Math.max(2, Math.ceil(estimatedZipSize / chunkSizeBytes));
                batches.push({
                    items: [it],
                    compBytes: cSize,
                    uncompBytes: uSize,
                    isChunkedFile: true,
                    chunkTotal: cTotal,
                    chunkSizeBytes: chunkSizeBytes,
                    relPath: it.relPath
                });
                totalRequests += cTotal;
                continue;
            }

            var exceedsCount = current.length >= maxFilesPerBatch;
            var exceedsComp = (curComp + cSize) > maxBatchCompBytes;
            var exceedsUncomp = (curUncomp + uSize) > maxBatchUncompBytes;

            if (current.length > 0 && (exceedsCount || exceedsComp || exceedsUncomp)) {
                batches.push({
                    items: current,
                    compBytes: curComp,
                    uncompBytes: curUncomp,
                    isChunkedFile: false,
                    chunkTotal: 1
                });
                totalRequests += 1;
                current = [];
                curComp = 0;
                curUncomp = 0;
            }

            current.push(it);
            curComp += cSize;
            curUncomp += uSize;
        }

        if (current.length > 0) {
            batches.push({
                items: current,
                compBytes: curComp,
                uncompBytes: curUncomp,
                isChunkedFile: false,
                chunkTotal: 1
            });
            totalRequests += 1;
        }

        batches.chunkSizeBytes = chunkSizeBytes;
        batches.totalRequests = totalRequests;
        return batches;
    }

    function buildMiniZipBlob(file, batchItems) {
        var lfhPromises = [];
        for (var i = 0; i < batchItems.length; i++) {
            (function (item) {
                var off = item.entry.localHeaderOffset;
                lfhPromises.push(readBlobSlice(file, off, off + 30));
            }(batchItems[i]));
        }

        return Promise.all(lfhPromises).then(function (lfhHeaders) {
            var parts = [];
            var cdParts = [];
            var offset = 0;
            var cdByteSize = 0;

            for (var i = 0; i < batchItems.length; i++) {
                var item = batchItems[i];
                var entry = item.entry;
                var lfhBytes = lfhHeaders[i];
                var lfhDv = new DataView(lfhBytes.buffer, lfhBytes.byteOffset, lfhBytes.byteLength);

                if (lfhDv.getUint32(0, true) !== LFH_SIG) {
                    throw new Error('Local File Header inválido para: ' + item.relPath);
                }

                var origNameLen = lfhDv.getUint16(26, true);
                var origExtraLen = lfhDv.getUint16(28, true);
                var dataStart = entry.localHeaderOffset + 30 + origNameLen + origExtraLen;
                var dataSlice = file.slice(dataStart, dataStart + entry.compSize);

                var entryNameStr = 'htdocs/' + item.relPath;
                var nameBytes = encodeUtf8(entryNameStr);
                var cleanFlags = (entry.flags & ~0x0008) | 0x0800;
                var versionNeeded = Math.max(20, entry.versionNeeded & 0xFF);
                if (entry.compSize >= 0xFFFFFFFF || entry.uncompSize >= 0xFFFFFFFF) {
                    throw new Error('Entrada excede limite de 4 GB para mini-lote: ' + item.relPath);
                }

                var newLfh = new Uint8Array(30);
                var newLfhDv = new DataView(newLfh.buffer);
                newLfhDv.setUint32(0, LFH_SIG, true);
                newLfhDv.setUint16(4, versionNeeded, true);
                newLfhDv.setUint16(6, cleanFlags, true);
                newLfhDv.setUint16(8, entry.method, true);
                newLfhDv.setUint16(10, entry.modTime, true);
                newLfhDv.setUint16(12, entry.modDate, true);
                newLfhDv.setUint32(14, entry.crc32 >>> 0, true);
                newLfhDv.setUint32(18, entry.compSize >>> 0, true);
                newLfhDv.setUint32(22, entry.uncompSize >>> 0, true);
                newLfhDv.setUint16(26, nameBytes.length, true);
                newLfhDv.setUint16(28, 0, true);

                var localOffsetForCd = offset;
                parts.push(newLfh, nameBytes, dataSlice);
                offset += 30 + nameBytes.length + entry.compSize;

                var newCd = new Uint8Array(46);
                var newCdDv = new DataView(newCd.buffer);
                newCdDv.setUint32(0, CD_SIG, true);
                newCdDv.setUint16(4, entry.versionMadeBy || 0x031E, true);
                newCdDv.setUint16(6, versionNeeded, true);
                newCdDv.setUint16(8, cleanFlags, true);
                newCdDv.setUint16(10, entry.method, true);
                newCdDv.setUint16(12, entry.modTime, true);
                newCdDv.setUint16(14, entry.modDate, true);
                newCdDv.setUint32(16, entry.crc32 >>> 0, true);
                newCdDv.setUint32(20, entry.compSize >>> 0, true);
                newCdDv.setUint32(24, entry.uncompSize >>> 0, true);
                newCdDv.setUint16(28, nameBytes.length, true);
                newCdDv.setUint16(30, 0, true);
                newCdDv.setUint16(32, 0, true);
                newCdDv.setUint16(34, 0, true);
                newCdDv.setUint16(36, 0, true);
                newCdDv.setUint32(38, entry.externalAttr >>> 0, true);
                newCdDv.setUint32(42, localOffsetForCd >>> 0, true);

                cdParts.push(newCd, nameBytes);
                cdByteSize += 46 + nameBytes.length;
            }

            var eocd = new Uint8Array(22);
            var eocdDv = new DataView(eocd.buffer);
            eocdDv.setUint32(0, EOCD_SIG, true);
            eocdDv.setUint16(4, 0, true);
            eocdDv.setUint16(6, 0, true);
            eocdDv.setUint16(8, batchItems.length, true);
            eocdDv.setUint16(10, batchItems.length, true);
            eocdDv.setUint32(12, cdByteSize >>> 0, true);
            eocdDv.setUint32(16, offset >>> 0, true);
            eocdDv.setUint16(20, 0, true);

            for (var c = 0; c < cdParts.length; c++) {
                parts.push(cdParts[c]);
            }
            parts.push(eocd);

            if (typeof Blob !== 'undefined') {
                return new Blob(parts, { type: 'application/zip' });
            }
            return parts;
        });
    }

    function prepareSingleFileMiniZip(file, item) {
        var entry = item.entry;
        return readBlobSlice(file, entry.localHeaderOffset, entry.localHeaderOffset + 30).then(function (lfhBytes) {
            var lfhDv = new DataView(lfhBytes.buffer, lfhBytes.byteOffset, lfhBytes.byteLength);
            if (lfhDv.getUint32(0, true) !== LFH_SIG) {
                throw new Error('Local File Header inválido para: ' + item.relPath);
            }
            var origNameLen = lfhDv.getUint16(26, true);
            var origExtraLen = lfhDv.getUint16(28, true);
            var dataStart = entry.localHeaderOffset + 30 + origNameLen + origExtraLen;

            var entryNameStr = 'htdocs/' + item.relPath;
            var nameBytes = encodeUtf8(entryNameStr);
            var cleanFlags = (entry.flags & ~0x0008) | 0x0800;
            var versionNeeded = Math.max(20, entry.versionNeeded & 0xFF);
            if (entry.compSize >= 0xFFFFFFFF || entry.uncompSize >= 0xFFFFFFFF) {
                throw new Error('Entrada excede limite de 4 GB para mini-lote: ' + item.relPath);
            }

            var prefix = new Uint8Array(30 + nameBytes.length);
            var pDv = new DataView(prefix.buffer);
            pDv.setUint32(0, LFH_SIG, true);
            pDv.setUint16(4, versionNeeded, true);
            pDv.setUint16(6, cleanFlags, true);
            pDv.setUint16(8, entry.method, true);
            pDv.setUint16(10, entry.modTime, true);
            pDv.setUint16(12, entry.modDate, true);
            pDv.setUint32(14, entry.crc32 >>> 0, true);
            pDv.setUint32(18, entry.compSize >>> 0, true);
            pDv.setUint32(22, entry.uncompSize >>> 0, true);
            pDv.setUint16(26, nameBytes.length, true);
            pDv.setUint16(28, 0, true);
            prefix.set(nameBytes, 30);

            var cdLen = 46 + nameBytes.length;
            var suffix = new Uint8Array(cdLen + 22);
            var sDv = new DataView(suffix.buffer);
            sDv.setUint32(0, CD_SIG, true);
            sDv.setUint16(4, entry.versionMadeBy || 0x031E, true);
            sDv.setUint16(6, versionNeeded, true);
            sDv.setUint16(8, cleanFlags, true);
            sDv.setUint16(10, entry.method, true);
            sDv.setUint16(12, entry.modTime, true);
            sDv.setUint16(14, entry.modDate, true);
            sDv.setUint32(16, entry.crc32 >>> 0, true);
            sDv.setUint32(20, entry.compSize >>> 0, true);
            sDv.setUint32(24, entry.uncompSize >>> 0, true);
            sDv.setUint16(28, nameBytes.length, true);
            sDv.setUint16(30, 0, true);
            sDv.setUint16(32, 0, true);
            sDv.setUint16(34, 0, true);
            sDv.setUint16(36, 0, true);
            sDv.setUint32(38, entry.externalAttr >>> 0, true);
            sDv.setUint32(42, 0, true);
            suffix.set(nameBytes, 46);

            sDv.setUint32(cdLen + 0, EOCD_SIG, true);
            sDv.setUint16(cdLen + 4, 0, true);
            sDv.setUint16(cdLen + 6, 0, true);
            sDv.setUint16(cdLen + 8, 1, true);
            sDv.setUint16(cdLen + 10, 1, true);
            sDv.setUint32(cdLen + 12, cdLen >>> 0, true);
            sDv.setUint32(cdLen + 16, (prefix.length + entry.compSize) >>> 0, true);
            sDv.setUint16(cdLen + 20, 0, true);

            var totalSize = prefix.length + entry.compSize + suffix.length;
            return {
                totalSize: totalSize,
                slice: function (start, end) {
                    var s = Math.max(0, start);
                    var e = Math.min(totalSize, end);
                    var chunkParts = [];
                    if (s < prefix.length && e > 0) {
                        chunkParts.push(prefix.subarray(s, Math.min(e, prefix.length)));
                    }
                    var dataBegin = prefix.length;
                    var dataEnd = prefix.length + entry.compSize;
                    if (e > dataBegin && s < dataEnd) {
                        var relS = Math.max(0, s - dataBegin);
                        var relE = Math.min(entry.compSize, e - dataBegin);
                        chunkParts.push(file.slice(dataStart + relS, dataStart + relE));
                    }
                    if (e > dataEnd && s < totalSize) {
                        var sufS = Math.max(0, s - dataEnd);
                        var sufE = Math.min(suffix.length, e - dataEnd);
                        chunkParts.push(suffix.subarray(sufS, sufE));
                    }
                    if (typeof Blob !== 'undefined') {
                        return new Blob(chunkParts, { type: 'application/octet-stream' });
                    }
                    return chunkParts;
                }
            };
        });
    }

    return {
        DEFAULT_CHUNK_SIZE_BYTES: DEFAULT_CHUNK_SIZE_BYTES,
        readRawEntries: readRawEntries,
        classifyEntries: classifyEntries,
        inspectZip: inspectZip,
        createBatches: createBatches,
        buildMiniZipBlob: buildMiniZipBlob,
        prepareSingleFileMiniZip: prepareSingleFileMiniZip
    };
}));
