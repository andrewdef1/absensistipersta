const permissionDetailModal = document.getElementById(
    "permission-detail-modal"
);

if (permissionDetailModal) {
    permissionDetailModal.addEventListener("show.bs.modal", async (event) => {
        const badgeTrigger = event.relatedTarget;
        const { permissionId } = badgeTrigger.dataset;
        const res = await fetch(permissionUrl + "?id=" + encodeURIComponent(permissionId));
        const data = await res.json();

        permissionDetailModal.querySelector("#permission-title").textContent = data.title ?? "";
        permissionDetailModal.querySelector("#permission-description").textContent = data.description ?? "";

        const acceptForm = permissionDetailModal.querySelector("#modal-permission-accept-form");
        if (acceptForm) {
            acceptForm.querySelector("#modal-permission-user-id").value = data.user_id ?? "";
            acceptForm.querySelector("#modal-permission-date").value = data.permission_date ?? "";
            acceptForm.classList.toggle("d-none", Boolean(data.is_accepted));
        }
    });
}
