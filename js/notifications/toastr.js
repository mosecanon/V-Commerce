// Legacy filename — notifications now delegate to the central modern alert
// system (assets/js/modern-alerts.js): AppAlert dialogs + modern toasts.
function showToast(message, type = "info") {
	if (window.__vcShowToast) return window.__vcShowToast(message, type);
	if (window.console) console.log(message);
}

function playSound(type) {
  const audio = new Audio(
    type === 'success'
      ? '/assets/sounds/success.mp3'
      : type === 'error'
      ? '/assets/sounds/error.mp3'
      : '/assets/sounds/warning.mp3'
  );
  audio.play();
}
