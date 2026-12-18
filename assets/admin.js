/* No dependencies and no requests outside this WordPress site. */
(function () {
  "use strict";
  document.querySelectorAll("[data-confirm-delete]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      if (!window.confirm("Slet den aktuelle servicebesked og servicedato for alle brugere? Dit firmanavn bevares.")) {
        event.preventDefault();
      }
    });
  });
  document.querySelectorAll(".wpsm-dismiss").forEach(function (button) {
    button.addEventListener("click", async function () {
      var card = button.closest(".wpsm-card");
      var error = card.querySelector(".wpsm-card-error");
      button.disabled = true;
      error.hidden = true;
      try {
        var body = new URLSearchParams({ action: "wpsm_dismiss", nonce: wpsmAdmin.nonce, record: card.dataset.record });
        var response = await fetch(wpsmAdmin.ajaxUrl, { method: "POST", credentials: "same-origin", body: body });
        var result = await response.json();
        if (!response.ok || !result.success) {
          throw new Error(result.data && result.data.message ? result.data.message : wpsmAdmin.error);
        }
        var notice = card.closest(".wpsm-notice");
        var nextTarget = document.querySelector("#wpbody-content h1, #wpbody-content h2");
        (notice || card).remove();
        if (nextTarget) {
          nextTarget.setAttribute("tabindex", "-1");
          nextTarget.focus({ preventScroll: true });
        }
      } catch (failure) {
        error.textContent = failure.message || wpsmAdmin.error;
        error.hidden = false;
        button.disabled = false;
      }
    });
  });
}());
