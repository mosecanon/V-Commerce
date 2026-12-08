function showToast(message, type = "info") {
	const existing = document.getElementById("toast-msg");
	if (existing) existing.remove();

	const toast = document.createElement("div");
	toast.id = "toast-msg";
	toast.textContent = message;

	let bgColor = "#1e293b";
	if (type === "success") bgColor = "#10b981";
	else if (type === "error") bgColor = "#ef4444";
	else if (type === "warning") bgColor = "#f59e0b";

	Object.assign(toast.style, {
		position: "fixed",
		top: "24px",
		right: "24px",
		background: bgColor,
		color: "#fff",
		padding: "12px 20px",
		borderRadius: "8px",
		fontSize: "14px",
		fontWeight: "600",
		boxShadow: "0 8px 24px rgba(0,0,0,0.3)",
		zIndex: "99999999",
		transition: "opacity 0.4s ease",
		opacity: "0.98",
	});

	document.body.appendChild(toast);
	setTimeout(() => toast.style.opacity = "0", 3500);
	setTimeout(() => toast.remove(), 3900);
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
