import toast from "../toast.js";
import { fetchWithToken, toFormurlenconded } from "../utils.js";

const QRCodeScannerModal = document.getElementById("qrcode-scanner-modal");

if (QRCodeScannerModal) {
    QRCodeScannerModal.addEventListener("show.bs.modal", async (event) => {
        const isEnter = event.relatedTarget.dataset.isEnter == "1";

        let html5QrcodeScanner = new Html5QrcodeScanner(
            "reader",
            {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
                rememberLastUsedCamera: false,
            },
            /* verbose= */ false
        );

        async function onScanSuccess(code) {
            await html5QrcodeScanner.clear();
            await handlePresence(isEnter ? enterPresenceUrl : outPresenceUrl, code);
            window.location.reload();
        }

        html5QrcodeScanner.render(onScanSuccess);
    });
}

async function handlePresence(baseurl, code) {
    const { data } = await fetchWithToken(baseurl, {
        method: "POST",
        headers: {
            "X-Requested-With": "XMLHttpRequest",
            "Content-type": "application/x-www-form-urlencoded; charset=UTF-8",
        },
        body: toFormurlenconded({ code }),
    });

    toast.show({
        title: "QRCode Absensi Pesan",
        body: data.message,
        colorClass: data.success ? toast.TOAST_SUCCESS : toast.TOAST_DANGER,
    });
}
