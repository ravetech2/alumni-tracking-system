(function () {
  "use strict";

  /* ------------------------------------------------------------------
   * Lightbox: any element with data-lightbox opens its full-size image.
   * Elements that share a data-group can be flipped through.
   * ----------------------------------------------------------------*/
  var dialog = document.getElementById("lightbox");
  if (dialog && typeof dialog.showModal === "function") {
    var img = dialog.querySelector("img");
    var caption = dialog.querySelector("figcaption");
    var group = [];
    var index = 0;

    function show(i) {
      index = (i + group.length) % group.length;
      var el = group[index];
      img.src = el.getAttribute("data-full");
      img.alt =
        el.getAttribute("data-alt") || el.getAttribute("data-caption") || "";
      caption.textContent = el.getAttribute("data-caption") || "";
    }

    document.addEventListener("click", function (e) {
      var trigger = e.target.closest("[data-lightbox]");
      if (!trigger) return;
      var name = trigger.getAttribute("data-group");
      group = Array.prototype.slice.call(
        document.querySelectorAll('[data-lightbox][data-group="' + name + '"]'),
      );
      show(group.indexOf(trigger));
      dialog.querySelector(".lb-prev").hidden = dialog.querySelector(
        ".lb-next",
      ).hidden = group.length < 2;
      dialog.showModal();
    });

    dialog.querySelector(".lb-close").addEventListener("click", function () {
      dialog.close();
    });
    dialog.querySelector(".lb-prev").addEventListener("click", function () {
      show(index - 1);
    });
    dialog.querySelector(".lb-next").addEventListener("click", function () {
      show(index + 1);
    });
    dialog.addEventListener("click", function (e) {
      if (e.target === dialog) dialog.close();
    });
    dialog.addEventListener("keydown", function (e) {
      if (e.key === "ArrowLeft") show(index - 1);
      if (e.key === "ArrowRight") show(index + 1);
    });
    dialog.addEventListener("close", function () {
      img.removeAttribute("src");
    });
  }

  /* ------------------------------------------------------------------
   * Share form: written story or video file upload (no YouTube/Vimeo).
   * ----------------------------------------------------------------*/
  var form = document.getElementById("shareForm");
  if (!form) return;

  var MAX_BYTES = 100 * 1024 * 1024;
  var ALLOWED = ["video/mp4", "video/webm", "video/quicktime"];
  var ALLOWED_EXT = /\.(mp4|webm|mov)$/i;

  var radios = form.querySelectorAll('input[name="testimonial_type"]');
  var messageField = document.getElementById("messageField");
  var messageLabel = document.getElementById("messageLabel");
  var message = messageField.querySelector("textarea");
  var videoField = document.getElementById("videoField");
  var fileInput = document.getElementById("videoFile");
  var info = document.getElementById("videoInfo");
  var preview = document.getElementById("videoPreview");
  var progress = document.getElementById("uploadProgress");
  var submit = form.querySelector('button[type="submit"]');
  var previewUrl = null;

  function mode() {
    var checked = form.querySelector('input[name="testimonial_type"]:checked');
    return checked ? checked.value : "text";
  }

  function applyMode() {
    var video = mode() === "video";
    videoField.hidden = !video;
    fileInput.required = video;
    message.required = !video;
    messageLabel.textContent = video
      ? "Short caption (optional)"
      : "Your story";
    message.placeholder = video
      ? "Add a sentence or two to go with your video."
      : "Tell us about your journey, the lessons you learned, and what you are proud of.";
    message.rows = video ? 3 : 7;
  }

  function size(bytes) {
    return bytes >= 1048576
      ? (bytes / 1048576).toFixed(1) + " MB"
      : Math.max(1, Math.round(bytes / 1024)) + " KB";
  }

  function clearPreview() {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
    preview.hidden = true;
    preview.removeAttribute("src");
    info.hidden = true;
    info.classList.remove("bad");
  }

  function fileProblem(file) {
    var typeOk =
      ALLOWED.indexOf(file.type) !== -1 || ALLOWED_EXT.test(file.name);
    if (!typeOk) return "Only MP4, WebM, or MOV videos are accepted.";
    if (file.size > MAX_BYTES)
      return "This video is " + size(file.size) + ". The limit is 100 MB.";
    return "";
  }

  fileInput.addEventListener("change", function () {
    clearPreview();
    var file = fileInput.files[0];
    if (!file) return;
    var problem = fileProblem(file);
    info.hidden = false;
    if (problem) {
      info.textContent = problem;
      info.classList.add("bad");
      fileInput.value = "";
      return;
    }
    info.textContent = file.name + " (" + size(file.size) + ")";
    previewUrl = URL.createObjectURL(file);
    preview.src = previewUrl;
    preview.hidden = false;
  });

  Array.prototype.forEach.call(radios, function (r) {
    r.addEventListener("change", applyMode);
  });
  applyMode();

  form.addEventListener("submit", function (e) {
    var file = fileInput.files[0];
    var uploading = mode() === "video" && file;

    // Plain submit for written stories, or if the browser lacks upload progress support.
    if (!uploading || !window.XMLHttpRequest || !window.FormData) {
      submit.disabled = true;
      submit.textContent = "Sending…";
      return;
    }

    e.preventDefault();
    var problem = fileProblem(file);
    if (problem) {
      info.hidden = false;
      info.classList.add("bad");
      info.textContent = problem;
      return;
    }

    var bar = progress.querySelector(".bar");
    var label = progress.querySelector("span");
    progress.hidden = false;
    bar.style.width = "0%";
    label.textContent = "Uploading 0%";
    submit.disabled = true;
    submit.textContent = "Uploading…";

    var xhr = new XMLHttpRequest();
    xhr.open("POST", form.getAttribute("action") || window.location.href);
    xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");
    xhr.upload.addEventListener("progress", function (ev) {
      if (!ev.lengthComputable) return;
      var pct = Math.round((ev.loaded / ev.total) * 100);
      bar.style.width = pct + "%";
      label.textContent =
        pct < 100 ? "Uploading " + pct + "%" : "Saving your video…";
    });
    xhr.addEventListener("load", function () {
      try {
        var data = JSON.parse(xhr.responseText);
        if (data && data.redirect) {
          window.location.href = data.redirect;
          return;
        }
      } catch (err) {
        /* fall through to the error state */
      }
      fail("The upload did not complete. Reload the page and try again.");
    });
    xhr.addEventListener("error", function () {
      fail(
        "The connection dropped during the upload. Check your internet and try again.",
      );
    });
    xhr.send(new FormData(form));

    function fail(text) {
      progress.hidden = true;
      submit.disabled = false;
      submit.textContent = "Send my story";
      info.hidden = false;
      info.classList.add("bad");
      info.textContent = text;
    }
  });
})();
