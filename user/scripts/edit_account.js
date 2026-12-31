const form = document.getElementById("accountEditForm");
const fieldModal = document.getElementById("fieldModal");
const fieldTitle = document.getElementById("fieldModalTitle");
const fieldDesc = document.getElementById("fieldModalDesc");
const fieldSlot = document.getElementById("fieldInputSlot");
const fieldCount = document.getElementById("fieldCharacterCount");
const fieldSave = document.getElementById("fieldModalSave");
const interestsModal = document.getElementById("interestsModal");
const interestCounter = document.getElementById("interestCounter");
const interestsPreview = document.getElementById("interestsPreview");
const photoInput = document.getElementById("photoInput");
const avatarPreview = document.getElementById("avatarPreview");

let activeField = null;
let activeMax = 0;
let activeRequired = false;

async function saveAccount() {
  const response = await fetch(form.action, {
    method: "POST",
    body: new FormData(form),
    credentials: "same-origin",
  });

  if (!response.ok) throw new Error(`HTTP ${response.status}`);
}

function showTemporaryToast(message, isError = false) {
  let toast = document.getElementById("toast");
  if (!toast) {
    toast = document.createElement("div");
    toast.id = "toast";
    toast.className = "toast";
    document.body.appendChild(toast);
  }

  toast.textContent = message;
  toast.classList.toggle("error", isError);
  toast.classList.add("show");
  toast.style.opacity = "1";

  setTimeout(() => {
    toast.style.opacity = "0";
  }, 2600);
}

function openOverlay(overlay) {
  if (!overlay) return;
  overlay.classList.add("open");
  overlay.setAttribute("aria-hidden", "false");
  document.body.style.overflow = "hidden";
}

function closeOverlay(overlay) {
  if (!overlay) return;
  overlay.classList.remove("open");
  overlay.setAttribute("aria-hidden", "true");
  document.body.style.overflow = "";
}

function getHiddenInput(name) {
  return document.getElementById(`field_${name}`);
}

function setValueText(name, value) {
  const el = document.getElementById(`value_${name}`);
  if (!el) return;
  const trimmedValue = value.trim();
  el.textContent = trimmedValue || (name === "tentang" ? "Tambahkan fakta menarik tentangmu" : "");

  const card = el.closest("[data-open-field]");
  if (!card) return;

  const label = card.querySelector(".profile-field-label");
  const baseLabel = card.dataset.label || label?.textContent?.replace(/:\s*$/, "") || "";
  card.classList.toggle("has-value", Boolean(trimmedValue));
  card.classList.toggle("is-empty", !trimmedValue);
  if (label) label.textContent = `${baseLabel}${trimmedValue ? ":" : ""}`;
}

function updateCounter(input) {
  if (!activeMax) {
    fieldCount.textContent = "";
    return;
  }
  const remaining = Math.max(0, activeMax - input.value.length);
  fieldCount.innerHTML = `<strong>${remaining}</strong> characters available`;
}

document.querySelectorAll("[data-open-field]").forEach((card) => {
  card.addEventListener("click", () => {
    activeField = card.dataset.openField;
    activeMax = Number(card.dataset.max || 0);
    activeRequired = card.dataset.required === "true";
    const hidden = getHiddenInput(activeField);
    const type = card.dataset.type || "text";

    fieldTitle.textContent = card.dataset.title || card.dataset.label || "";
    fieldDesc.textContent = card.dataset.desc || "";
    fieldSlot.innerHTML = "";

    const input = document.createElement(type === "textarea" ? "textarea" : "input");
    input.className = type === "textarea" ? "modal-textarea" : "modal-input";
    if (type !== "textarea") input.type = type;
    input.placeholder = card.dataset.placeholder || "";
    input.value = hidden?.value || "";
    if (activeMax) input.maxLength = activeMax;
    if (activeRequired) input.required = true;
    input.addEventListener("input", () => updateCounter(input));
    fieldSlot.appendChild(input);
    updateCounter(input);

    openOverlay(fieldModal);
    requestAnimationFrame(() => input.focus());
  });
});

fieldSave?.addEventListener("click", async () => {
  const input = fieldSlot.querySelector("input, textarea");
  if (!activeField || !input) return;
  if (activeRequired && !input.value.trim()) {
    input.focus();
    return;
  }

  const hidden = getHiddenInput(activeField);
  if (hidden) hidden.value = input.value.trim();
  fieldSave.disabled = true;

  try {
    await saveAccount();
    setValueText(activeField, input.value);
    if (activeField === "nama") {
      const profileName = document.querySelector(".edit-avatar-card strong");
      if (profileName) profileName.textContent = input.value.trim();
    }
    closeOverlay(fieldModal);
    showTemporaryToast("Profil berhasil disimpan.");
  } catch (error) {
    showTemporaryToast("Gagal menyimpan profil, coba lagi.", true);
  } finally {
    fieldSave.disabled = false;
  }
});

document.querySelectorAll("[data-close-modal]").forEach((button) => {
  button.addEventListener("click", () => closeOverlay(fieldModal));
});

fieldModal?.addEventListener("click", (event) => {
  if (event.target === fieldModal) closeOverlay(fieldModal);
});

document.querySelectorAll("[data-open-interests]").forEach((button) => {
  button.addEventListener("click", () => openOverlay(interestsModal));
});

function selectedInterests() {
  return Array.from(document.querySelectorAll(".interest-pill.selected")).map((pill) => pill.dataset.interest);
}

function renderInterestsPreview(values) {
  if (!interestsPreview) return;
  interestsPreview.innerHTML = "";

  if (values.length) {
    values.slice(0, 5).forEach((value) => {
      const chip = document.createElement("span");
      chip.textContent = value;
      interestsPreview.appendChild(chip);
    });
    return;
  }

  for (let i = 0; i < 3; i += 1) {
    const chip = document.createElement("button");
    chip.type = "button";
    chip.className = "interest-chip-button";
    chip.innerHTML = "<span>+</span>";
    chip.addEventListener("click", () => openOverlay(interestsModal));
    interestsPreview.appendChild(chip);
  }
}

function updateInterestCounter() {
  if (!interestCounter) return;
  const count = selectedInterests().length;
  interestCounter.textContent = `${count}/20 selected`;
}

document.querySelectorAll(".interest-pill").forEach((pill) => {
  pill.addEventListener("click", () => {
    const selected = selectedInterests();
    if (!pill.classList.contains("selected") && selected.length >= 20) return;
    pill.classList.toggle("selected");
    updateInterestCounter();
  });
});

document.getElementById("interestsSave")?.addEventListener("click", async () => {
  const values = selectedInterests();
  const hidden = getHiddenInput("minat");
  const saveButton = document.getElementById("interestsSave");
  if (hidden) hidden.value = values.join(", ");
  if (saveButton) saveButton.disabled = true;

  try {
    await saveAccount();
    renderInterestsPreview(values);
    closeOverlay(interestsModal);
    showTemporaryToast("Minat berhasil disimpan.");
  } catch (error) {
    showTemporaryToast("Gagal menyimpan minat, coba lagi.", true);
  } finally {
    if (saveButton) saveButton.disabled = false;
  }
});

document.querySelectorAll("[data-close-interests]").forEach((button) => {
  button.addEventListener("click", () => closeOverlay(interestsModal));
});

interestsModal?.addEventListener("click", (event) => {
  if (event.target === interestsModal) closeOverlay(interestsModal);
});

document.querySelector("[data-photo-trigger]")?.addEventListener("click", () => {
  photoInput?.click();
});

photoInput?.addEventListener("change", function () {
  const file = this.files[0];
  if (!file) return;

  const allowed = ["image/jpeg", "image/png", "image/webp"];
  if (!allowed.includes(file.type)) {
    alert("Format tidak didukung. Gunakan JPG, PNG, atau WebP.");
    this.value = "";
    return;
  }

  if (file.size > 2 * 1024 * 1024) {
    alert("Ukuran foto maksimal 2MB.");
    this.value = "";
    return;
  }

  const reader = new FileReader();
  reader.onload = async (event) => {
    avatarPreview.innerHTML = `<img src="${event.target.result}" alt="Preview" />`;
    try {
      await saveAccount();
      photoInput.value = "";
      showTemporaryToast("Foto profil berhasil disimpan.");
    } catch (error) {
      showTemporaryToast("Gagal menyimpan foto, coba lagi.", true);
    }
  };
  reader.readAsDataURL(file);
});

document.addEventListener("keydown", (event) => {
  if (event.key !== "Escape") return;
  closeOverlay(fieldModal);
  closeOverlay(interestsModal);
});

const toast = document.getElementById("toast");
if (toast) {
  setTimeout(() => {
    toast.style.opacity = "0";
  }, 3500);
}

updateInterestCounter();
