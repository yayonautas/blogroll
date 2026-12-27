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

// Etiquetas sugeridas al guardar y al editar un enlace.
function tagsIn(value) {
  return value
    .split(/[\s,]+/)
    .map((tag) => tag.replace(/^#+/, "").toLowerCase())
    .filter(Boolean);
}

function setUpSuggestions(form) {
  const box = form.querySelector(".suggestions");
  const { csrf, url, title, description, tags: field, id } = form.elements;
  let result = { tags: [], error: null };
  let latest = 0;

  const draw = () => {
    box.textContent = result.error ?? "";
    if (result.error) return;
    const current = tagsIn(field.value);
    const pending = result.tags.filter((tag) => !current.includes(tag));
    if (pending.length === 0) return;
    box.append("Sugeridas:");
    for (const tag of pending) {
      const button = document.createElement("button");
      button.type = "button";
      button.textContent = `+ ${tag}`;
      button.setAttribute("aria-label", `Añadir etiqueta ${tag}`);
      button.addEventListener("click", () => {
        field.value = `${field.value.trim()} ${tag}`.trim();
        draw();
        field.focus();
      });
      box.append(button);
    }
  };

  // La IA, si está configurada, solo se consulta al abrir la edición, no con cada cambio.
  const load = async (ai) => {
    if (!url.value.trim() && !title.value.trim()) return;
    const turn = ++latest;
    const slow = setTimeout(() => (box.textContent = "Buscando etiquetas sugeridas…"), 400);
    let answer;
    try {
      const response = await fetch(form.dataset.suggest, {
        method: "POST",
        body: new URLSearchParams({
          csrf: csrf.value,
          id: id?.value ?? "",
          url: url.value,
          title: title.value,
          description: description.value,
          ai: ai ? "1" : "",
        }),
      });
      answer = await response.json();
    } catch {
      answer = { tags: [], error: "No se pudieron sugerir etiquetas ahora." };
    }
    clearTimeout(slow);
    if (turn !== latest) return; // Ya hay una petición más reciente.
    result = answer;
    draw();
  };

  field.addEventListener("input", draw);
  for (const input of [url, title, description]) input.addEventListener("change", () => load(false));
  load(true);
}
for (const form of document.querySelectorAll("form[data-suggest]")) setUpSuggestions(form);
