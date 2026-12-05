// resources/js/content-livewire.ts
var activeFocalSurfaces = /* @__PURE__ */ new WeakSet();
var focalDraggingSurface = null;
function clampFocal(value) {
	return Number(Math.max(0, Math.min(100, value)).toFixed(2));
}
function syncFocalSurface(surface, x, y) {
	const clampedX = clampFocal(x);
	const clampedY = clampFocal(y);
	const marker = surface.querySelector("[data-content-focal-marker]");
	const img = surface.querySelector("img");
	const drawer = surface.closest("[data-content-inspector-drawer]") ?? document.body;
	const xInput = drawer.querySelector("[data-content-focal-x-input]");
	const yInput = drawer.querySelector("[data-content-focal-y-input]");
	if (marker !== null) {
		marker.style.left = `${clampedX}%`;
		marker.style.top = `${clampedY}%`;
	}
	if (img !== null) img.style.objectPosition = `${clampedX}% ${clampedY}%`;
	if (xInput !== null) {
		xInput.value = String(clampedX);
		xInput.dispatchEvent(new Event("input", { bubbles: true }));
	}
	if (yInput !== null) {
		yInput.value = String(clampedY);
		yInput.dispatchEvent(new Event("input", { bubbles: true }));
	}
}
function updateFocalFromPointer(surface, event) {
	const rect = surface.getBoundingClientRect();
	if (rect.width <= 0 || rect.height <= 0) return;
	syncFocalSurface(surface, (event.clientX - rect.left) / rect.width * 100, (event.clientY - rect.top) / rect.height * 100);
}
function onDocumentClick(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	const openTrigger = target.closest("[data-content-lightbox-open]");
	if (openTrigger !== null) {
		const dialogId = openTrigger.dataset.contentLightboxOpen ?? "";
		const dialog = dialogId !== "" ? document.getElementById(dialogId) : null;
		if (dialog instanceof HTMLDialogElement && !dialog.open) {
			event.preventDefault();
			dialog.showModal();
		}
		return;
	}
	const closeTrigger = target.closest("[data-content-lightbox-close]");
	if (closeTrigger !== null) {
		const dialog = closeTrigger.closest("dialog");
		if (dialog !== null && dialog.open) dialog.close();
	}
}
function onPointerDown(event) {
	if (!(event.target instanceof Element)) return;
	const surface = event.target.closest("[data-content-focal-surface]");
	if (surface !== null) {
		activeFocalSurfaces.add(surface);
		focalDraggingSurface = surface;
		updateFocalFromPointer(surface, event);
	}
}
function onPointerMove(event) {
	if (focalDraggingSurface !== null && activeFocalSurfaces.has(focalDraggingSurface)) updateFocalFromPointer(focalDraggingSurface, event);
}
function onPointerUp() {
	focalDraggingSurface = null;
}
function onDocumentKeydown(event) {
	if (!(event.target instanceof Element)) return;
	const surface = event.target.closest("[data-content-focal-surface]");
	if (surface !== null) {
		const drawer = surface.closest("[data-content-inspector-drawer]") ?? document.body;
		const xInput = drawer.querySelector("[data-content-focal-x-input]");
		const yInput = drawer.querySelector("[data-content-focal-y-input]");
		const currentX = Number(xInput?.value ?? 50);
		const currentY = Number(yInput?.value ?? 50);
		const step = event.shiftKey ? 10 : 1;
		if (event.key === "ArrowLeft") {
			event.preventDefault();
			syncFocalSurface(surface, currentX - step, currentY);
		} else if (event.key === "ArrowRight") {
			event.preventDefault();
			syncFocalSurface(surface, currentX + step, currentY);
		} else if (event.key === "ArrowUp") {
			event.preventDefault();
			syncFocalSurface(surface, currentX, currentY - step);
		} else if (event.key === "ArrowDown") {
			event.preventDefault();
			syncFocalSurface(surface, currentX, currentY + step);
		}
		return;
	}
	const inlineBox = event.target.closest("[data-content-inline-input]");
	if (inlineBox === null) return;
	if (event.key === "Escape") {
		event.preventDefault();
		inlineBox.querySelector("[data-content-inline-cancel]")?.click();
		return;
	}
	if (event.key === "Enter" && (event.ctrlKey || event.metaKey)) {
		event.preventDefault();
		inlineBox.querySelector("[data-content-inline-save]")?.click();
	}
}
function onDraftChanged() {
	if (document.querySelector("[data-content-draft-bar][data-content-reload-on-draft=\"true\"]") !== null) window.location.reload();
}
function onStructureChanged() {
	if (document.querySelector("[data-content-canvas]") === null) window.location.reload();
}
if (document.documentElement.dataset.contentLivewireScript === void 0) {
	document.documentElement.dataset.contentLivewireScript = "ready";
	document.addEventListener("click", onDocumentClick, true);
	document.addEventListener("pointerdown", onPointerDown, true);
	document.addEventListener("pointermove", onPointerMove, true);
	document.addEventListener("pointerup", onPointerUp, true);
	document.addEventListener("keydown", onDocumentKeydown, true);
	window.addEventListener("content-draft-changed", onDraftChanged);
	window.addEventListener("content-structure-changed", onStructureChanged);
}
