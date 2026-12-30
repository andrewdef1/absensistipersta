import toast from "./toast.js";

// handle livewire event
window.addEventListener("showToast", (event) => {
    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
    let data = {
        title: "Informasi",
        body: detail.message,
        colorClass: toast.TOAST_DANGER, // default
    };
    if (detail.success) data["colorClass"] = toast.TOAST_SUCCESS;
    toast.show(data);
});

window.addEventListener("redirect", (event) => {
    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
    window.location.assign(detail.url);
});

window.addEventListener("livewire-scroll", (event) => {
    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
    window.scrollTo({
        top: detail.top,
        behavior: "smooth",
    });
});
