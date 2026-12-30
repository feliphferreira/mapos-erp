$().ready(function () {
    setTimeout(function () {
        $('div.alert').delay(1500).fadeOut(400); // "div.alert" é a div que tem a class alert do elemento que deseja manipular.
    }, 2500); // O valor é representado em milisegundos.
});

// Removendo o atributo tittle para dispositivos moveis.
$(document).ready(function () {
    if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
        $(".tip-top").removeAttr("title");
    }
});

function showTimer() {
    var time = new Date();
    var hour = time.getHours();
    var minute = time.getMinutes();
    var second = time.getSeconds();

    if (hour < 10) hour = "0" + hour;
    if (minute < 10) minute = "0" + minute;
    if (second < 10) second = "0" + second;

    var st = hour + ":" + minute + ":" + second; document.getElementById("timer").innerHTML = st;
}

function initTimer() {

    // O metodo nativo setInterval executa uma determinada funcao em um determinado tempo
    setInterval(showTimer, 1000);
}

// Preservação global de posição de scroll ao abrir/fechar modais Bootstrap 2
(function () {
    if (window.__maposGlobalModalScrollBound || typeof jQuery === 'undefined') return;
    window.__maposGlobalModalScrollBound = true;
    var $ = jQuery;
    var savedScrollY = null;

    $(document).on('show show.bs.modal', '.modal', function () {
        if (savedScrollY === null && !document.documentElement.classList.contains('mapos-modal-scroll-lock')) {
            savedScrollY = Math.round(window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0);
        }
        document.documentElement.classList.add('mapos-modal-scroll-lock');
        document.body.classList.add('mapos-modal-scroll-lock');
    });

    $(document).on('hidden hidden.bs.modal', '.modal', function () {
        setTimeout(function () {
            if ($('.modal.in:visible').length === 0 && $('.modal.in').length === 0) {
                document.documentElement.classList.remove('mapos-modal-scroll-lock');
                document.body.classList.remove('mapos-modal-scroll-lock');
                if (savedScrollY !== null) {
                    var restoreY = savedScrollY;
                    savedScrollY = null;
                    window.scrollTo(0, restoreY);
                    if (typeof window.requestAnimationFrame === 'function') {
                        window.requestAnimationFrame(function () {
                            window.scrollTo(0, restoreY);
                        });
                    }
                }
            }
        }, 0);
    });
})();
