<template>
    <div class="barcode-input-container">
        <div class="input-group">
            <input
                type="text"
                v-model="barcode"
                @input="validateBarcode"
                :class="inputClasses"
                :placeholder="currentMode === 'ean13' ? 'Введіть штрих-код EAN-13 або скануйте' : 'Скануйте Data Matrix або введіть код'"
                :maxlength="currentMode === 'ean13' ? 13 : 255"
                :disabled="loading"
                ref="barcodeInput"
            >
            <button
                v-if="isMobileDevice && !isScanning"
                class="btn btn-outline-primary"
                type="button"
                @click="startScanner"
                :disabled="loading || !wasmReady"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-upc-scan" viewBox="0 0 16 16">
                    <path d="M1.5 1a.5.5 0 0 0-.5.5v3a.5.5 0 0 1-1 0v-3A1.5 1.5 0 0 1 1.5 0h3a.5.5 0 0 1 0 1zM11 .5a.5.5 0 0 1 .5-.5h3A1.5 1.5 0 0 1 16 1.5v3a.5.5 0 0 1-1 0v-3a.5.5 0 0 0-.5-.5h-3a.5.5 0 0 1-.5-.5M.5 11a.5.5 0 0 1 .5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 1 0 1h-3A1.5 1.5 0 0 1 0 14.5v-3a.5.5 0 0 1 .5-.5m15 0a.5.5 0 0 1 .5.5v3a1.5 1.5 0 0 1-1.5 1.5h-3a.5.5 0 0 1 0-1h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 1 .5-.5M3 4.5a.5.5 0 0 1 1 0v7a.5.5 0 0 1-1 0zm2 0a.5.5 0 0 1 1 0v7a.5.5 0 0 1-1 0zm2 0a.5.5 0 0 1 1 0v7a.5.5 0 0 1-1 0zm2 0a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5zm3 0a.5.5 0 0 1 1 0v7a.5.5 0 0 1-1 0z"/>
                </svg>
            </button>
            <button
                v-else-if="isMobileDevice && isScanning"
                class="btn btn-outline-danger"
                type="button"
                @click="stopScanner"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-sign-stop-fill" viewBox="0 0 16 16">
                    <path d="M10.371 8.277v-.553c0-.827-.422-1.234-.987-1.234-.572 0-.99.407-.99 1.234v.553c0 .83.418 1.237.99 1.237.565 0 .987-.408.987-1.237m2.586-.24c.463 0 .735-.272.735-.744s-.272-.741-.735-.741h-.774v1.485z"/>
                    <path d="M4.893 0a.5.5 0 0 0-.353.146L.146 4.54A.5.5 0 0 0 0 4.893v6.214a.5.5 0 0 0 .146.353l4.394 4.394a.5.5 0 0 0 .353.146h6.214a.5.5 0 0 0 .353-.146l4.394-4.394a.5.5 0 0 0 .146-.353V4.893a.5.5 0 0 0-.146-.353L11.46.146A.5.5 0 0 0 11.107 0zM3.16 10.08c-.931 0-1.447-.493-1.494-1.132h.653c.065.346.396.583.891.583.524 0 .83-.246.83-.62 0-.303-.203-.467-.637-.572l-.656-.164c-.61-.147-.978-.51-.978-1.078 0-.706.597-1.184 1.444-1.184.853 0 1.386.475 1.436 1.087h-.645c-.064-.32-.352-.542-.797-.542-.472 0-.77.246-.77.6 0 .261.196.437.553.522l.654.161c.673.164 1.06.487 1.06 1.11 0 .736-.574 1.228-1.544 1.228Zm3.427-3.51V10h-.665V6.57H4.753V6h3.006v.568H6.587Zm4.458 1.16v.544c0 1.131-.636 1.805-1.661 1.805-1.026 0-1.664-.674-1.664-1.805V7.73c0-1.136.638-1.807 1.664-1.807s1.66.674 1.66 1.807ZM11.52 6h1.535c.82 0 1.316.55 1.316 1.292 0 .747-.501 1.289-1.321 1.289h-.865V10h-.665V6.001Z"/>
                </svg>
            </button>
            <span class="input-group-text">
                <div v-if="loading" class="spinner-border spinner-border-sm" role="status">
                    <span class="visually-hidden">Завантаження...</span>
                </div>
                <span v-else-if="barcode && validationStatus === 'valid'" class="text-success">
                    <i class="fas fa-check-circle"></i>
                </span>
                <span v-else-if="barcode && validationStatus === 'invalid'" class="text-danger">
                    <i class="fas fa-times-circle"></i>
                </span>
                <span v-else class="text-muted">
                    <i class="fas fa-barcode"></i>
                </span>
            </span>
        </div>

        <!-- Сканер -->
        <div v-if="isScanning" class="scanner-container mt-3">
            <div class="scanner-overlay">
                <video ref="videoElement" class="scanner-video w-100" playsinline muted></video>
                <div
                    ref="scannerFrame"
                    class="scanner-frame"
                    :class="{ 'scanner-frame--datamatrix': currentMode === 'datamatrix' }"
                ></div>
                <div class="scanner-instructions text-center text-white mt-2">
                    {{ currentMode === 'ean13' ? 'Наведіть камеру на штрих-код' : 'Наведіть камеру на Data Matrix' }}
                </div>
            </div>
            <div class="text-center mt-2">
                <button class="btn btn-secondary btn-sm" type="button" @click="stopScanner">
                    <i class="fas fa-times me-1"></i> Скасувати сканування
                </button>
            </div>
        </div>

        <div v-if="showHelp && currentMode === 'ean13'" class="form-text text-muted mt-2">
            Штрих-код EAN-13 має містити рівно 13 цифр
        </div>

        <div v-if="errorMessage" class="alert alert-danger mt-2 mb-0" role="alert">
            {{ errorMessage }}
        </div>
    </div>
</template>

<script>
import initWasm, { BarcodeScanner, ScanMode } from '@/wasm/barcode_scanner.js';

export default {
    name: 'BarcodeInput',

    props: {
        value: {
            type: String,
            default: ''
        },
        // 'ean13' або 'datamatrix'
        mode: {
            type: String,
            default: 'ean13',
            validator: (val) => ['ean13', 'datamatrix'].includes(val)
        },
        showHelp: {
            type: Boolean,
            default: true
        },
        autoValidate: {
            type: Boolean,
            default: true
        },
        autoStartScanner: {
            type: Boolean,
            default: true
        }
    },

    data() {
        return {
            barcode: this.value,
            currentMode: this.mode,
            validationStatus: null,
            loading: false,
            errorMessage: '',
            isScanning: false,
            isMobileDevice: false,
            wasmReady: false,

            // Не-реактивні внутрішні об'єкти (уникаємо зайвого проксіювання Vue)
            wasmScanner: null,
            mediaStream: null,
            rafId: null,
            offscreenCanvas: null,
            offscreenCtx: null
        };
    },

    async mounted() {
        this.detectMobileDevice();

        // Створюємо єдиний offscreen canvas на весь час життя компонента
        this.offscreenCanvas = document.createElement('canvas');
        this.offscreenCtx = this.offscreenCanvas.getContext('2d', {
            willReadFrequently: true,
            alpha: false
        });

        try {
            await initWasm();
            const initialWasmMode = this.currentMode === 'datamatrix' ? ScanMode.DataMatrix : ScanMode.Ean13;
            this.wasmScanner = new BarcodeScanner(initialWasmMode);
            this.wasmReady = true;
        } catch (err) {
            console.error('Помилка ініціалізації Wasm-сканера:', err);
            this.errorMessage = 'Не вдалося завантажити модуль розпізнавання.';
            return;
        }

        if (this.isMobileDevice && this.autoStartScanner && !this.barcode) {
            setTimeout(() => {
                if (!this.isScanning && !this.barcode) {
                    this.startScanner();
                }
            }, 300);
        }
    },

    beforeUnmount() {
        this.stopScanner();
        if (this.wasmScanner) {
            this.wasmScanner.free();
            this.wasmScanner = null;
        }
    },

    watch: {
        value(newVal) {
            this.barcode = newVal;
            if (this.autoValidate) {
                this.validateBarcode();
            }
        },
        mode(newMode) {
            this.setScanMode(newMode);
        }
    },

    computed: {
        inputClasses() {
            return {
                'form-control': true,
                'is-valid': this.validationStatus === 'valid',
                'is-invalid': this.validationStatus === 'invalid',
                'loading': this.loading
            };
        }
    },

    methods: {
        detectMobileDevice() {
            this.isMobileDevice = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
        },

        setScanMode(newMode) {
            if (!['ean13', 'datamatrix'].includes(newMode)) return;
            this.currentMode = newMode;
            this.clearValidation();

            if (this.wasmScanner) {
                const wasmMode = newMode === 'datamatrix' ? ScanMode.DataMatrix : ScanMode.Ean13;
                this.wasmScanner.set_mode(wasmMode);
            }
        },

        async startScanner() {
            if (!this.wasmReady || this.isScanning) return;

            try {
                this.isScanning = true;
                this.errorMessage = '';

                this.mediaStream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: 'environment' },
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    },
                    audio: false
                });

                await this.$nextTick();

                const videoElement = this.$refs.videoElement;
                if (!videoElement) {
                    this.stopScanner();
                    return;
                }

                videoElement.srcObject = this.mediaStream;
                await videoElement.play();

                this.rafId = requestAnimationFrame(this.scanFrame);
            } catch (error) {
                console.error('Помилка доступу до камери:', error);
                this.errorMessage = 'Не вдалося отримати доступ до камери. Перевірте дозволи.';
                this.stopScanner();
            }
        },

        scanFrame() {
            if (!this.isScanning) return;

            const video = this.$refs.videoElement;
            const frameEl = this.$refs.scannerFrame;

            if (!video || !frameEl || video.readyState < video.HAVE_ENOUGH_DATA || !this.wasmScanner) {
                this.rafId = requestAnimationFrame(this.scanFrame);
                return;
            }

            const vw = video.videoWidth;
            const vh = video.videoHeight;
            const rect = video.getBoundingClientRect();

            if (vw > 0 && vh > 0 && rect.width > 0 && rect.height > 0) {
                // Вираховуємо реальні координати рамки прицілу з урахуванням object-fit: cover
                const scale = Math.max(rect.width / vw, rect.height / vh);
                const visibleWidth = rect.width / scale;
                const visibleHeight = rect.height / scale;

                const frameRect = frameEl.getBoundingClientRect();
                // Додаємо невеликий запас (+15%), щоб не обрізати краї коду
                const cropW = Math.min(vw, Math.round((frameRect.width / scale) * 1.15));
                const cropH = Math.min(vh, Math.round((frameRect.height / scale) * 1.15));

                const cropX = Math.max(0, Math.round((vw - cropW) / 2));
                const cropY = Math.max(0, Math.round((vh - cropH) / 2));

                if (this.offscreenCanvas.width !== cropW || this.offscreenCanvas.height !== cropH) {
                    this.offscreenCanvas.width = cropW;
                    this.offscreenCanvas.height = cropH;
                }

                this.offscreenCtx.drawImage(
                    video,
                    cropX, cropY, cropW, cropH,
                    0, 0, cropW, cropH
                );

                const imageData = this.offscreenCtx.getImageData(0, 0, cropW, cropH);
                const result = this.wasmScanner.decode_frame(imageData.data, cropW, cropH);

                if (result) {
                    this.handleScannedCode(result);
                    return; // Зупиняємо цикл, якщо код успішно прийнято (або продовжуємо нижче при помилці)
                }
            }

            this.rafId = requestAnimationFrame(this.scanFrame);
        },

        stopScanner() {
            this.isScanning = false;

            if (this.rafId) {
                cancelAnimationFrame(this.rafId);
                this.rafId = null;
            }

            if (this.mediaStream) {
                this.mediaStream.getTracks().forEach(track => track.stop());
                this.mediaStream = null;
            }

            const videoElement = this.$refs.videoElement;
            if (videoElement) {
                videoElement.srcObject = null;
            }
        },

        handleScannedCode(scannedCode) {
            if (this.currentMode === 'ean13') {
                const cleanCode = scannedCode.replace(/[^\d]/g, '');

                if (cleanCode.length === 13 && this.validateEAN13(cleanCode)) {
                    this.barcode = cleanCode;
                    this.validateBarcode();
                    this.stopScanner();

                    this.$nextTick(() => {
                        this.$refs.barcodeInput?.focus();
                    });
                } else {
                    // Якщо кадр змазався і прочитався з хибною контрольною сумою — не зупиняємо камеру, скануємо далі
                    this.rafId = requestAnimationFrame(this.scanFrame);
                }
            } else {
                // Режим Data Matrix
                this.barcode = scannedCode;
                this.validationStatus = 'valid';
                this.errorMessage = '';
                this.$emit('input', this.barcode);
                this.$emit('valid', this.barcode);
                if (typeof beep === 'function') beep();
                this.stopScanner();

                this.$nextTick(() => {
                    this.$refs.barcodeInput?.focus();
                });
            }
        },

        validateBarcode() {
            this.$emit('input', this.barcode);

            if (!this.barcode) {
                this.validationStatus = null;
                this.errorMessage = '';
                return;
            }

            if (this.currentMode === 'datamatrix') {
                this.validationStatus = 'valid';
                this.errorMessage = '';
                this.$emit('valid', this.barcode);
                return;
            }

            if (this.barcode.length !== 13) {
                this.validationStatus = 'invalid';
                this.errorMessage = 'Штрих-код має містити рівно 13 цифр';
                return;
            }

            if (!/^\d+$/.test(this.barcode)) {
                this.validationStatus = 'invalid';
                this.errorMessage = 'Штрих-код має містити тільки цифри';
                return;
            }

            if (this.validateEAN13(this.barcode)) {
                this.validationStatus = 'valid';
                this.errorMessage = '';
                this.$emit('valid', this.barcode);
                if (typeof beep === 'function') beep();
            } else {
                this.validationStatus = 'invalid';
                this.errorMessage = 'Невірний штрих-код EAN-13';
                this.$emit('invalid', this.barcode);
                if (typeof beep === 'function') {
                    beep(450, 700, 0.2);
                    beep(450, 700, 0.2);
                }
            }
        },

        testBeep() {
            if (typeof beep === 'function') beep();
        },

        validateEAN13(barcode) {
            if (barcode.length !== 13) return false;

            const digits = barcode.split('').map(Number);
            const checkDigit = digits[12];

            let sum = 0;
            for (let i = 0; i < 12; i++) {
                sum += digits[i] * (i % 2 === 0 ? 1 : 3);
            }

            const calculatedCheckDigit = (10 - (sum % 10)) % 10;

            return checkDigit === calculatedCheckDigit;
        },

        clearValidation() {
            this.validationStatus = null;
            this.errorMessage = '';
        },

        reset() {
            this.barcode = '';
            this.clearValidation();
            this.stopScanner();
        },

        manualScan() {
            this.startScanner();
        }
    }
};
</script>

<style scoped>
.barcode-input-container {
    max-width: 400px;
}

.input-group-text {
    min-width: 50px;
    justify-content: center;
}

.spinner-border-sm {
    width: 1rem;
    height: 1rem;
}

.fas {
    font-size: 1.1rem;
}

.scanner-container {
    position: relative;
    border-radius: 8px;
    overflow: hidden;
    background: #000;
}

.scanner-video {
    height: 300px;
    object-fit: cover;
    display: block;
}

.scanner-overlay {
    position: relative;
}

.scanner-frame {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 220px;
    height: 110px;
    border: 3px solid #00ff00;
    border-radius: 8px;
    box-shadow: 0 0 0 1000px rgba(0, 0, 0, 0.5);
    transition: width 0.2s ease, height 0.2s ease;
}

.scanner-frame--datamatrix {
    width: 170px;
    height: 170px;
}

.scanner-instructions {
    position: absolute;
    bottom: 10px;
    left: 0;
    right: 0;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.8);
}

@media (max-width: 576px) {
    .scanner-video {
        height: 250px;
    }

    .scanner-frame {
        width: 200px;
        height: 85px;
    }

    .scanner-frame--datamatrix {
        width: 150px;
        height: 150px;
    }
}
</style>