/* No dependencies and no requests outside this WordPress site. */
(function () {
  "use strict";
  var useDefaults = document.querySelector("[data-use-defaults]");
  if (useDefaults) {
    useDefaults.addEventListener("click", function () {
      document.getElementById("wpsm-title").value = useDefaults.dataset.title;
      document.getElementById("wpsm-message").value = useDefaults.dataset.message;
      document.querySelector("[data-defaults-status]").textContent = "Standardbeskeden er indsat. Tryk Gem servicebesked for at publicere den.";
      document.getElementById("wpsm-message").focus();
    });
  }
  document.querySelectorAll("[data-confirm-delete]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      if (!window.confirm("Slet den aktuelle servicebesked og servicedato for alle brugere? Din nøgle, dit firmanavn og din standardbesked bevares.")) {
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
  document.querySelectorAll("[data-copy]").forEach(function (button) {
    button.addEventListener("click", async function () {
      var status = document.querySelector("[data-copy-status]");
      try {
        await navigator.clipboard.writeText(document.getElementById(button.dataset.copy).textContent);
        status.textContent = wpsmAdmin.copied;
      } catch (_) {
        status.textContent = wpsmAdmin.copyError;
      }
    });
  });
  var generate = document.querySelector("[data-generate-key]");
  if (generate) {
    generate.addEventListener("click", function () {
      var bytes = new Uint8Array(32);
      crypto.getRandomValues(bytes);
      var input = document.getElementById("wpsm-key");
      input.value = Array.from(bytes, function (byte) { return byte.toString(16).padStart(2, "0"); }).join("");
      input.type = "text";
      input.focus();
      input.select();
      document.querySelector("[data-key-status]").textContent = "Ny nøgle genereret. Kopiér den til din passwordmanager, og tryk derefter Gem nøgle.";
    });
  }
}());
