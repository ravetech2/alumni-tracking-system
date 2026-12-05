// Small progressive enhancement: prevent accidental double-submit.
document.querySelectorAll("form").forEach((form) => {
  form.addEventListener("submit", () => {
    const button = form.querySelector(
      'button[type="submit"],button:not([type])',
    );
    if (button && !form.dataset.confirmed) {
      button.dataset.originalText = button.textContent;
      button.textContent = "Please wait…";
      button.disabled = true;
    }
  });
});
