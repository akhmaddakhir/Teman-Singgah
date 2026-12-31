function showToast(message, isError = false) {
  let toast = document.getElementById("settingsToast");
  if (!toast) {
    toast = document.createElement("div");
    toast.id = "settingsToast";
    toast.className = "settings-toast";
    document.body.appendChild(toast);
  }

  toast.textContent = message;
  toast.classList.toggle("error", isError);
  toast.classList.add("show");

  setTimeout(() => {
    toast.classList.remove("show");
  }, 2600);
}

async function saveNotificationPreference(input) {
  const previousValue = !input.checked;
  input.disabled = true;

  try {
    const response = await fetch("./update_notification_preferences.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      credentials: "same-origin",
      body: JSON.stringify({
        preference: input.dataset.pref,
        enabled: input.checked,
      }),
    });

    const result = await response.json();
    if (!response.ok || !result.ok) throw new Error(result.message || "Gagal menyimpan preferensi.");
    showToast(result.message || "Preferensi notifikasi disimpan.");
  } catch (error) {
    input.checked = previousValue;
    showToast(error.message || "Gagal menyimpan preferensi.", true);
  } finally {
    input.disabled = false;
  }
}

document.querySelectorAll(".toggle-switch input[data-pref]").forEach((input) => {
  input.addEventListener("change", () => saveNotificationPreference(input));
});

document.querySelectorAll("[data-modal]").forEach((button) => {
  button.addEventListener("click", () => {
    const modal = document.getElementById(`modal-${button.dataset.modal}`);
    modal?.classList.add("open");
  });
});

document.querySelectorAll("[data-close-modal]").forEach((button) => {
  button.addEventListener("click", () => {
    button.closest(".settings-modal-overlay")?.classList.remove("open");
  });
});

document.querySelectorAll(".settings-modal-overlay").forEach((overlay) => {
  overlay.addEventListener("click", (event) => {
    if (event.target === overlay) overlay.classList.remove("open");
  });
});

document.querySelectorAll(".settings-eye-btn").forEach((button) => {
  button.addEventListener("click", () => {
    const input = document.getElementById(button.dataset.target);
    if (!input) return;
    input.type = input.type === "password" ? "text" : "password";
  });
});
