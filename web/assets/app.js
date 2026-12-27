// Mejoras sobre páginas que ya funcionan sin JavaScript.
"use strict";

const toast = document.getElementById("toast");
let toastTimer;
function showToast(message) {
  toast.textContent = message;
  toast.hidden = false;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => (toast.hidden = true), 4000);
}
if (!toast.hidden) showToast(toast.textContent);

// Botón de guardar: se arrastra, no se pulsa.
document.getElementById("bookmarklet")?.addEventListener("click", (event) => {
  event.preventDefault();
  showToast("Arrástralo a tu barra de marcadores, no hagas clic aquí.");
});

// Ventanita del botón de guardar: avisa al servidor y se cierra al terminar.
if (window.opener) {
  const popup = document.querySelector("#add-form input[name=popup]");
  if (popup) popup.value = "1";
  if (document.querySelector("[data-close-popup]")) setTimeout(() => window.close(), 900);
}

for (const form of document.querySelectorAll("form[data-autosubmit]")) {
  form.addEventListener("change", () => {
    const status = form.querySelector("[role=status]");
    if (status) status.textContent = form.dataset.autosubmit;
    form.requestSubmit();
  });
}

// Evita guardar dos veces por un doble clic.
document.addEventListener("submit", (event) => {
  const form = event.target;
  if (form.method !== "post") return;
  if (form.dataset.sent) event.preventDefault();
  form.dataset.sent = "1";
});
window.addEventListener("pageshow", () => {
  for (const form of document.querySelectorAll("form[data-sent]")) delete form.dataset.sent;
});

// Etiquetas sugeridas al editar un enlace.
function tagsIn(value) {
  return value
    .split(/[\s,]+/)
    .map((tag) => tag.replace(/^#+/, "").toLowerCase())
    .filter(Boolean);
}

async function loadSuggestions(form) {
  const box = form.querySelector(".suggestions");
  const field = form.elements.tags;
  const say = (text) => {
    box.textContent = text;
  };
  say("Buscando etiquetas sugeridas…");

  let result;
  try {
    const response = await fetch(form.dataset.suggest, {
      method: "POST",
      body: new URLSearchParams({ csrf: form.elements.csrf.value, id: form.elements.id.value }),
    });
    result = await response.json();
  } catch {
    result = { tags: [], error: "No se pudieron sugerir etiquetas ahora." };
  }

  const draw = () => {
    if (result.error) return say(result.error);
    const current = tagsIn(field.value);
    const pending = result.tags.filter((tag) => !current.includes(tag));
    say("");
    if (pending.length === 0) {
      if (result.tags.length > 0) say("Ya has añadido todas las etiquetas sugeridas.");
      return;
    }
    box.append("Sugeridas:");
    for (const tag of pending) {
      const button = document.createElement("button");
      button.type = "button";
      button.textContent = `+ ${tag}`;
      button.setAttribute("aria-label", `Añadir etiqueta ${tag}`);
      button.addEventListener("click", () => {
        field.value = `${field.value.trim()} ${tag}`.trim();
        draw();
      });
      box.append(button);
    }
  };
  field.addEventListener("input", draw);
  draw();
}
for (const form of document.querySelectorAll("form[data-suggest]")) loadSuggestions(form);
