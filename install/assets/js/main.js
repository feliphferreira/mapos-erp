var onFormSubmit = function ($form) {
  $form.find('[type="submit"]').attr('disabled', 'disabled').find(".loader").removeClass("hide");
  $form.find('[type="submit"]').find(".button-text").addClass("hide");
  $("#alert-container").html("");
};
var onSubmitSussess = function ($form) {
  $form.find('[type="submit"]').removeAttr('disabled').find(".loader").addClass("hide");
  $form.find('[type="submit"]').find(".button-text").removeClass("hide");
};
var onSubmitError = function ($form, message) {
  onSubmitSussess($form);
  $("#alert-container").html('<div class="alert alert-danger" role="alert">' + message + '</div>');
};

$(document).ready(function () {
  var $preInstallationTab = $("#pre-installation-tab"),
    $configurationTab = $("#configuration-tab");

  $(".form-next").click(function () {
    if ($preInstallationTab.hasClass("active")) {
      $preInstallationTab.removeClass("active");
      $configurationTab.addClass("active");
      $("#pre-installation").find("i").removeClass("fa-circle-o").addClass("fa-check-circle");
      $("#configuration").addClass("active");
      $("#host").focus();
    }
  });

  $("#config-form").submit(function () {
    var $form = $(this);
    onFormSubmit($form);
    $form.ajaxSubmit({
      dataType: "json",
      timeout: 60000,
      success: function (result) {
        onSubmitSussess($form, result);
        if (result.success) {
          $configurationTab.removeClass("active");
          $("#configuration").find("i").removeClass("fa-circle-o").addClass("fa-check-circle");
          $("#finished").find("i").removeClass("fa-circle-o").addClass("fa-check-circle");
          $("#finished").addClass("active");
          $("#finished-tab").addClass("active");
        } else {
          onSubmitError($form, result.message || 'Ocorreu um erro desconhecido.');
        }
      },
      error: function (xhr, status, error) {
        var msg = 'Erro ao processar a instalação.';
        if (status === 'timeout') {
          msg = 'O servidor demorou muito para responder. Verifique as permissões de escrita na pasta /application e tente novamente.';
        } else if (xhr.responseText) {
          // Mostra resposta crua do servidor (ex: erro PHP)
          msg = 'Erro do servidor: ' + xhr.responseText.substring(0, 300);
        } else if (error) {
          msg = 'Erro: ' + error;
        }
        onSubmitError($form, msg);
      }
    });
    return false;
  });

});

