<template>
    <v-container fluid class="fill-height bg-grey-lighten-3 pa-4">
        <!-- Header Section -->
        <v-row class="mb-4">
            <v-col cols="12">
                <v-card class="pa-4 d-flex justify-space-between align-center rounded-lg shadow-sm">
                    <h1 class="text-h5 font-weight-bold text-blue-darken-2">
                        <v-icon color="blue-darken-2" class="mr-3">mdi-image-edit</v-icon>
                        Trình Chỉnh Sửa Ảnh Nâng Cao
                    </h1>
                    <v-btn color="primary" @click="saveImage" :disabled="!currentImage.src" class="text-none">
                        <v-icon start>mdi-download</v-icon>
                        Lưu Ảnh
                    </v-btn>
                </v-card>
            </v-col>
        </v-row>

        <v-row class="flex-grow-1">
            <!-- Left Panel: Drag & Drop Area -->
            <v-col cols="12" md="3">
                <v-card
                    class="d-flex flex-column align-center justify-center rounded-lg pa-6 fill-height"
                    outlined
                    @drop.prevent="onDrop"
                    @dragover.prevent="onDragOver"
                    @dragleave="onDragLeave"
                    :style="{ 'background-color': isDragOver ? '#e3f2fd' : '#f8f9fa', 'border': isDragOver ? '2px dashed #2196F3' : '2px dashed #bdbdbd' }"
                    style="transition: all 0.3s ease;"
                >
                    <v-icon size="90" color="blue-darken-2" class="mb-4 bounce-animation">mdi-cloud-upload</v-icon>
                    <v-card-text class="text-center">
                        <p class="text-h6 font-weight-semibold text-grey-darken-2 mb-3">Kéo & Thả ảnh vào đây</p>
                        <p class="text-body-1 text-grey-darken-1 mb-4">- HOẶC -</p>
                        <v-btn class="btn-grad text-none" @click="$refs.fileInput.$refs.input.click()">
                            <v-icon start>mdi-folder-open</v-icon> Duyệt Tập Tin
                        </v-btn>
                        <v-file-input
                            ref="fileInput"
                            accept="image/*"
                            @change="onFileChange"
                            style="display: none;"
                        />
                    </v-card-text>
                </v-card>
                <div class="mt-4">
                    <v-btn block class="text-none mb-2" color="blue-grey-lighten-4" @click="resetFilters" :disabled="!currentImage.src">
                        <v-icon start>mdi-undo</v-icon> Đặt Lại Bộ Lọc
                    </v-btn>
                    <v-btn block class="text-none" color="red-lighten-2" @click="clearCanvas" :disabled="!currentImage.src">
                        <v-icon start>mdi-close-circle</v-icon> Xóa Canvas
                    </v-btn>
                </div>
            </v-col>

            <!-- Canvas Section -->
            <v-col cols="12" md="6">
                <v-card class="d-flex align-center justify-center rounded-lg fill-height bg-grey-darken-4 relative overflow-hidden">
                    <canvas ref="canvas" id="editorCanvas" class="max-w-full max-h-full block cursor-crosshair"></canvas>

                    <!-- Crop Overlay -->
                    <div v-if="isCropMode" class="crop-overlay">
                        <div ref="cropAreaBox" class="crop-area-box"
                            :style="{ left: cropRect.x / (canvasScale.x || 1) + 'px', top: cropRect.y / (canvasScale.y || 1) + 'px', width: cropRect.width / (canvasScale.x || 1) + 'px', height: cropRect.height / (canvasScale.y || 1) + 'px' }"
                            @mousedown="onCropAreaMouseDown">
                            <div class="crop-handle nw" data-handle="nw"></div>
                            <div class="crop-handle n" data-handle="n"></div>
                            <div class="crop-handle ne" data-handle="ne"></div>
                            <div class="crop-handle e" data-handle="e"></div>
                            <div class="crop-handle se" data-handle="se"></div>
                            <div class="crop-handle s" data-handle="s"></div>
                            <div class="crop-handle sw" data-handle="sw"></div>
                            <div class="crop-handle w" data-handle="w"></div>
                        </div>
                        <div class="overlay-mask" :style="{ width: '100%', height: cropRect.y / (canvasScale.y || 1) + 'px', left: '0', top: '0' }"></div>
                        <div class="overlay-mask" :style="{ width: '100%', height: (canvasHeight - (cropRect.y + cropRect.height)) / (canvasScale.y || 1) + 'px', left: '0', bottom: '0' }"></div>
                        <div class="overlay-mask" :style="{ width: cropRect.x / (canvasScale.x || 1) + 'px', height: cropRect.height / (canvasScale.y || 1) + 'px', left: '0', top: cropRect.y / (canvasScale.y || 1) + 'px' }"></div>
                        <div class="overlay-mask" :style="{ width: (canvasWidth - (cropRect.x + cropRect.width)) / (canvasScale.x || 1) + 'px', height: cropRect.height / (canvasScale.y || 1) + 'px', right: '0', top: cropRect.y / (canvasScale.y || 1) + 'px' }"></div>
                    </div>

                    <!-- Loading Overlay -->
                    <div v-if="isLoading" class="loading-overlay">
                        <v-progress-circular indeterminate color="white" size="64" width="6"></v-progress-circular>
                        <span class="ml-4 text-h6">Đang xử lý ảnh...</span>
                    </div>
                </v-card>
            </v-col>

            <!-- Right Panel: Controls -->
            <v-col cols="12" md="2">
                <v-card class="pa-4 rounded-lg fill-height d-flex flex-column" outlined>
                    <p class="text-h6 font-weight-semibold text-grey-darken-2 mb-4 border-b pb-3">Bộ Lọc & Chỉnh Sửa</p>

                    <!-- Filter Sliders -->
                    <v-slider
                        v-model="contrast"
                        min="0"
                        max="200"
                        label="Độ Tương Phản"
                        thumb-label="always"
                        class="mt-0 pt-0"
                        hide-details
                        @input="applyFilters"
                        :disabled="!currentImage.src || isCropMode"
                    >
                        <template v-slot:append>{{ contrast }}%</template>
                    </v-slider>

                    <v-slider
                        v-model="brightness"
                        min="0"
                        max="200"
                        label="Độ Sáng"
                        thumb-label="always"
                        class="mt-0 pt-0"
                        hide-details
                        @input="applyFilters"
                        :disabled="!currentImage.src || isCropMode"
                    >
                        <template v-slot:append>{{ brightness }}%</template>
                    </v-slider>

                    <v-slider
                        v-model="saturation"
                        min="0"
                        max="200"
                        label="Độ Bão Hòa"
                        thumb-label="always"
                        class="mt-0 pt-0"
                        hide-details
                        @input="applyFilters"
                        :disabled="!currentImage.src || isCropMode"
                    >
                        <template v-slot:append>{{ saturation }}%</template>
                    </v-slider>

                    <v-slider
                        v-model="grayscale"
                        min="0"
                        max="100"
                        label="Độ Xám"
                        thumb-label="always"
                        class="mt-0 pt-0"
                        hide-details
                        @input="applyFilters"
                        :disabled="!currentImage.src || isCropMode"
                    >
                        <template v-slot:append>{{ grayscale }}%</template>
                    </v-slider>

                    <v-divider class="my-4"></v-divider>

                    <!-- Transform Buttons -->
                    <p class="text-body-1 font-weight-medium text-grey-darken-2 mb-2">Thao Tác Ảnh:</p>
                    <v-row dense>
                        <v-col cols="6">
                            <v-btn block class="text-none" color="blue-grey-lighten-1" @click="transformImage('rotateLeft')" :disabled="!currentImage.src || isCropMode">
                                <v-icon start>mdi-rotate-left</v-icon> Xoay
                            </v-btn>
                        </v-col>
                        <v-col cols="6">
                            <v-btn block class="text-none" color="blue-grey-lighten-1" @click="transformImage('rotateRight')" :disabled="!currentImage.src || isCropMode">
                                <v-icon start>mdi-rotate-right</v-icon> Xoay
                            </v-btn>
                        </v-col>
                        <v-col cols="6">
                            <v-btn block class="text-none" color="blue-grey-lighten-1" @click="transformImage('flipH')" :disabled="!currentImage.src || isCropMode">
                                <v-icon start>mdi-reflect-horizontal</v-icon> Lật Ngang
                            </v-btn>
                        </v-col>
                        <v-col cols="6">
                            <v-btn block class="text-none" color="blue-grey-lighten-1" @click="transformImage('flipV')" :disabled="!currentImage.src || isCropMode">
                                <v-icon start>mdi-reflect-vertical</v-icon> Lật Dọc
                            </v-btn>
                        </v-col>
                    </v-row>

                    <v-divider class="my-4"></v-divider>

                    <!-- Crop Controls -->
                    <p class="text-body-1 font-weight-medium text-grey-darken-2 mb-2">Cắt Ảnh:</p>
                    <v-btn v-if="!isCropMode" block class="text-none" color="primary" @click="toggleCropMode(true)" :disabled="!currentImage.src">
                        <v-icon start>mdi-crop</v-icon> Cắt Ảnh
                    </v-btn>
                    <v-btn v-if="isCropMode" block class="text-none mb-2" color="success" @click="applyCrop">
                        <v-icon start>mdi-check-circle</v-icon> Áp Dụng Cắt
                    </v-btn>
                    <v-btn v-if="isCropMode" block class="text-none" color="red" @click="cancelCrop">
                        <v-icon start>mdi-cancel</v-icon> Hủy Cắt
                    </v-btn>
                </v-card>
            </v-col>
        </v-row>

        <!-- Custom Message Box -->
        <v-snackbar
            v-model="showMessageBox"
            :timeout="3000"
            :color="messageType === 'success' ? 'green-darken-2' : 'red-darken-2'"
            location="top right"
        >
            {{ messageText }}
        </v-snackbar>
    </v-container>
</template>

<script>
export default {
    // Vuetify layout is handled by the parent structure (e.g., defaultD in your original code).
    // If running standalone, you might need a simple Vue app wrapper.
    layout: 'defaultEdit',
    data() {
        return {
            // Filter values
            contrast: 100,
            brightness: 100,
            saturation: 100,
            grayscale: 0,

            // Image data
            originalImage: new Image(), // Stores the initially loaded image
            currentImage: new Image(),  // Stores the image after transformations (rotate, flip)
            imageData: null,            // Stores pixel data for filters, derived from currentImage

            // UI state
            isDragOver: false,
            isLoading: false,
            isCropMode: false,

            // Message box
            showMessageBox: false,
            messageText: '',
            messageType: 'info', // 'success' or 'error'

            // Cropping state
            isDraggingCrop: false,
            isResizingCrop: false,
            activeHandle: null,
            startCropX: 0,
            startCropY: 0,
            // cropRect represents the crop area in canvas's pixel coordinates
            cropRect: { x: 0, y: 0, width: 0, height: 0 },
            initialCropRect: { x: 0, y: 0, width: 0, height: 0 }, // For canceling crop
            originalImageDimensions: { width: 0, height: 0 }, // Dimensions of the *currentImage* (after any transforms)
            canvasWidth: 0, // Actual rendered width of canvas
            canvasHeight: 0, // Actual rendered height of canvas
            canvasScale: { x: 1, y: 1 }, // Scale factor from CSS pixels to canvas pixels
        };
    },
    computed: {
        ctx() {
            // Return the 2D rendering context of the canvas
            return this.$refs.canvas ? this.$refs.canvas.getContext('2d', { willReadFrequently: true }) : null;
        }
    },
    methods: {
        // --- Utility Functions ---
        showMessage(message, type = 'info') {
            this.messageText = message;
            this.messageType = type;
            this.showMessageBox = true;
        },

        showLoading() {
            this.isLoading = true;
        },

        hideLoading() {
            this.isLoading = false;
        },

        truncate(value) {
            return Math.min(255, Math.max(0, value));
        },

        // --- Drag & Drop Handlers ---
        onDragOver(e) {
            e.preventDefault();
            this.isDragOver = true;
        },

        onDragLeave() {
            this.isDragOver = false;
        },

        onDrop(e) {
            this.isDragOver = false;
            const file = e.dataTransfer.files[0];
            this.loadImage(file);
        },

        // --- File Input Handler ---
        onFileChange(file) {
            if (file) {
                this.loadImage(file);
            }
        },

        // --- Image Loading & Initial Drawing ---
        loadImage(file) {
            if (!file || !file.type.startsWith('image/')) {
                this.showMessage('Vui lòng chọn một tập tin hình ảnh.', 'error');
                return;
            }

            this.showLoading();
            const reader = new FileReader();
            reader.onload = (e) => {
                this.originalImage = new Image();
                this.originalImage.src = e.target.result;
                this.originalImage.onload = () => {
                    this.currentImage = new Image();
                    this.currentImage.src = this.originalImage.src; // Initialize currentImage from original
                    this.currentImage.onload = () => {
                        this.originalImageDimensions = { width: this.currentImage.width, height: this.currentImage.height };
                        this.drawImageOnCanvas(this.currentImage);
                        this.resetFilterSliders(); // Reset sliders to default for new image
                        this.hideLoading();
                        this.showMessage('Đã tải ảnh thành công!', 'success');
                        this.toggleCropMode(false); // Ensure crop mode is off for new image
                    };
                };
                this.originalImage.onerror = () => {
                    this.hideLoading();
                    this.showMessage('Không thể tải ảnh. Vui lòng kiểm tra định dạng.', 'error');
                };
            };
            reader.readAsDataURL(file);
        },

        drawImageOnCanvas(imgToDraw, isApplyingCrop = false) {
            if (!this.ctx) return;

            const canvas = this.$refs.canvas;
            const parent = canvas.parentElement;

            // Get parent dimensions
            const parentWidth = parent.clientWidth;
            const parentHeight = parent.clientHeight;

            let imgWidth = imgToDraw.width;
            let imgHeight = imgToDraw.height;

            // Calculate canvas dimensions to fit parent while maintaining aspect ratio
            const aspectRatio = imgWidth / imgHeight;
            let drawWidth = parentWidth;
            let drawHeight = parentHeight;

            if (drawWidth / drawHeight > aspectRatio) {
                drawWidth = drawHeight * aspectRatio;
            } else {
                drawHeight = drawWidth / aspectRatio;
            }

            // Set canvas's internal drawing dimensions (pixel resolution)
            canvas.width = imgWidth;
            canvas.height = imgHeight;

            // Set canvas's CSS dimensions for display
            canvas.style.width = `${drawWidth}px`;
            canvas.style.height = `${drawHeight}px`;

            this.canvasWidth = imgWidth; // Store internal canvas width
            this.canvasHeight = imgHeight; // Store internal canvas height

            // Calculate the scale factor from CSS display size to internal canvas pixels
            this.canvasScale.x = canvas.width / drawWidth;
            this.canvasScale.y = canvas.height / drawHeight;

            this.ctx.clearRect(0, 0, canvas.width, canvas.height);
            this.ctx.drawImage(imgToDraw, 0, 0, canvas.width, canvas.height);

            // Store original pixel data after scaling to canvas dimensions for filter application
            if (!isApplyingCrop) {
                this.imageData = this.ctx.getImageData(0, 0, canvas.width, canvas.height);
            }
        },

        // --- Filter Management ---
        resetFilterSliders() {
            this.contrast = 100;
            this.brightness = 100;
            this.saturation = 100;
            this.grayscale = 0;
        },

        applyFilters() {
            if (!this.imageData || this.isCropMode) return; // Do not apply filters in crop mode

            this.showLoading();

            // Create a temporary canvas to apply filters on `currentImage`'s current state
            // This ensures filters are applied on the transformed image (rotated/flipped),
            // but without compounding filter effects.
            const tempCanvas = document.createElement('canvas');
            tempCanvas.width = this.canvasWidth;
            tempCanvas.height = this.canvasHeight;
            const tempCtx = tempCanvas.getContext('2d');
            tempCtx.drawImage(this.currentImage, 0, 0, tempCanvas.width, tempCanvas.height);
            let tempImageData = tempCtx.getImageData(0, 0, tempCanvas.width, tempCanvas.height);
            let data = tempImageData.data;

            const contrastVal = this.contrast / 100;
            const brightnessVal = this.brightness / 100; // Factor for brightness
            const saturationVal = this.saturation / 100;
            const grayscaleVal = this.grayscale / 100;

            for (let i = 0; i < data.length; i += 4) {
                let r = data[i];
                let g = data[i + 1];
                let b = data[i + 2];

                // Grayscale
                if (grayscaleVal > 0) {
                    const gray = 0.299 * r + 0.587 * g + 0.114 * b;
                    r = gray + (r - gray) * (1 - grayscaleVal);
                    g = gray + (g - gray) * (1 - grayscaleVal);
                    b = gray + (b - gray) * (1 - grayscaleVal);
                }

                // Saturation
                if (saturationVal !== 1) {
                    const P = Math.sqrt(r * r * 0.299 + g * g * 0.587 + b * b * 0.114);
                    r = P + (r - P) * saturationVal;
                    g = P + (g - P) * saturationVal;
                    b = P + (b - P) * saturationVal;
                }

                // Brightness
                if (brightnessVal !== 1) {
                    r *= brightnessVal;
                    g *= brightnessVal;
                    b *= brightnessVal;
                }

                // Contrast
                if (contrastVal !== 1) {
                    r = this.truncate(((r / 255 - 0.5) * contrastVal + 0.5) * 255);
                    g = this.truncate(((g / 255 - 0.5) * contrastVal + 0.5) * 255);
                    b = this.truncate(((b / 255 - 0.5) * contrastVal + 0.5) * 255);
                }

                data[i] = this.truncate(r);
                data[i + 1] = this.truncate(g);
                data[i + 2] = this.truncate(b);
            }
            this.ctx.putImageData(tempImageData, 0, 0);
            this.hideLoading();
        },

        resetFilters() {
            if (!this.originalImage.src) return;
            this.resetFilterSliders();
            // Redraw from original to reset all applied filters
            this.currentImage.src = this.originalImage.src; // Ensure currentImage is also reset
            this.currentImage.onload = () => {
                this.drawImageOnCanvas(this.currentImage);
                this.showMessage('Đã đặt lại tất cả bộ lọc.', 'info');
            };
        },

        clearCanvas() {
            if (!this.ctx) return;
            this.ctx.clearRect(0, 0, this.$refs.canvas.width, this.$refs.canvas.height);
            this.$refs.canvas.width = 0;
            this.$refs.canvas.height = 0;
            this.$refs.canvas.style.width = '100%';
            this.$refs.canvas.style.height = 'auto';
            this.originalImage = new Image();
            this.currentImage = new Image();
            this.imageData = null;
            this.resetFilterSliders();
            this.toggleCropMode(false); // Exit crop mode
            this.showMessage('Đã xóa canvas.', 'info');
        },

        // --- Image Transformations ---
        transformImage(type) {
            if (!this.currentImage.src) {
                this.showMessage('Vui lòng tải ảnh trước khi thực hiện thao tác.', 'error');
                return;
            }
            this.showLoading();

            const tempCanvas = document.createElement('canvas');
            const tempCtx = tempCanvas.getContext('2d');

            let newWidth = this.currentImage.width;
            let newHeight = this.currentImage.height;

            if (type === 'rotateLeft' || type === 'rotateRight') {
                [newWidth, newHeight] = [newHeight, newWidth]; // Swap dimensions for rotation
                tempCanvas.width = newWidth;
                tempCanvas.height = newHeight;

                tempCtx.translate(newWidth / 2, newHeight / 2);
                if (type === 'rotateRight') {
                    tempCtx.rotate(Math.PI / 2);
                } else {
                    tempCtx.rotate(-Math.PI / 2);
                }
                tempCtx.drawImage(this.currentImage, -this.currentImage.width / 2, -this.currentImage.height / 2);

            } else if (type === 'flipH' || type === 'flipV') {
                tempCanvas.width = newWidth;
                tempCanvas.height = newHeight;
                tempCtx.translate(newWidth / 2, newHeight / 2);
                if (type === 'flipH') {
                    tempCtx.scale(-1, 1);
                } else { // flipV
                    tempCtx.scale(1, -1);
                }
                tempCtx.drawImage(this.currentImage, -this.currentImage.width / 2, -this.currentImage.height / 2);
            }

            this.currentImage.src = tempCanvas.toDataURL(); // Update currentImage with transformed version
            this.currentImage.onload = () => {
                this.originalImageDimensions = { width: this.currentImage.width, height: this.currentImage.height }; // Update dimensions after transform
                this.drawImageOnCanvas(this.currentImage); // Redraw with new dimensions
                this.hideLoading();
                this.showMessage(`Ảnh đã được ${type === 'rotateLeft' ? 'xoay trái' : type === 'rotateRight' ? 'xoay phải' : type === 'flipH' ? 'lật ngang' : 'lật dọc'}!`, 'info');
            };
        },

        // --- Crop Functionality ---
        toggleCropMode(enable) {
            if (!this.currentImage.src) {
                this.showMessage('Vui lòng tải ảnh trước khi cắt.', 'error');
                return;
            }
            this.isCropMode = typeof enable === 'boolean' ? enable : !this.isCropMode;

            if (this.isCropMode) {
                // Initialize crop rectangle to full image size if not already set or cleared
                if (this.cropRect.width === 0 || this.cropRect.height === 0 || this.cropRect.width !== this.canvasWidth || this.cropRect.height !== this.canvasHeight) {
                    this.cropRect = {
                        x: 0,
                        y: 0,
                        width: this.canvasWidth,
                        height: this.canvasHeight
                    };
                }
                this.initialCropRect = { ...this.cropRect }; // Save initial state for cancel
                this.showMessage('Chế độ cắt ảnh đã bật. Kéo để chọn vùng hoặc điều chỉnh.', 'info');
            } else {
                // When exiting crop mode, redraw the canvas to clear any temporary crop overlays
                this.drawImageOnCanvas(this.currentImage);
            }
        },

        updateCropOverlay() {
            // Vue's reactivity will handle updating the style bindings of cropAreaBox and masks
            // based on changes to this.cropRect.
            // Constraints are applied in mousemove/mouseup handlers.
        },

        getHandleType(event) {
            const target = event.target;
            if (target.classList.contains('crop-handle')) {
                return target.dataset.handle;
            }
            return null;
        },

        onCropAreaMouseDown(e) {
            if (!this.isCropMode) return;

            const handleType = this.getHandleType(e);
            const canvas = this.$refs.canvas;
            const rect = canvas.getBoundingClientRect();
            let mouseX = e.clientX - rect.left;
            let mouseY = e.clientY - rect.top;

            // Scale mouse coordinates to canvas pixels
            this.startCropX = mouseX * this.canvasScale.x;
            this.startCropY = mouseY * this.canvasScale.y;

            if (handleType) {
                this.isResizingCrop = true;
                this.activeHandle = handleType;
                e.stopPropagation(); // Prevent canvas dragging
            } else if (
                this.startCropX >= this.cropRect.x && this.startCropX <= (this.cropRect.x + this.cropRect.width) &&
                this.startCropY >= this.cropRect.y && this.startCropY <= (this.cropRect.y + this.cropRect.height)
            ) {
                this.isDraggingCrop = true;
                e.stopPropagation(); // Prevent canvas dragging
            } else {
                // Start new selection if clicking outside current box
                this.isDraggingCrop = true; // Still using isDraggingCrop for new selection
                this.cropRect = {
                    x: this.startCropX,
                    y: this.startCropY,
                    width: 0,
                    height: 0
                };
            }
            window.addEventListener('mousemove', this.onCropAreaMouseMove);
            window.addEventListener('mouseup', this.onCropAreaMouseUp);
        },

        onCropAreaMouseMove(e) {
            if (!this.isCropMode || (!this.isDraggingCrop && !this.isResizingCrop)) return;

            const canvas = this.$refs.canvas;
            const rect = canvas.getBoundingClientRect();
            let mouseX = e.clientX - rect.left;
            let mouseY = e.clientY - rect.top;

            // Scale mouse coordinates to canvas pixels
            mouseX *= this.canvasScale.x;
            mouseY *= this.canvasScale.y;

            let { x, y, width, height } = this.cropRect;

            if (this.isResizingCrop) {
                switch (this.activeHandle) {
                    case 'nw':
                        width += x - mouseX;
                        height += y - mouseY;
                        x = mouseX;
                        y = mouseY;
                        break;
                    case 'n':
                        height += y - mouseY;
                        y = mouseY;
                        break;
                    case 'ne':
                        width = mouseX - x;
                        height += y - mouseY;
                        y = mouseY;
                        break;
                    case 'e':
                        width = mouseX - x;
                        break;
                    case 'se':
                        width = mouseX - x;
                        height = mouseY - y;
                        break;
                    case 's':
                        height = mouseY - y;
                        break;
                    case 'sw':
                        width += x - mouseX;
                        height = mouseY - y;
                        x = mouseX;
                        break;
                    case 'w':
                        width += x - mouseX;
                        x = mouseX;
                        break;
                }
                // Ensure minimum size and stay within canvas bounds
                const minSize = 20;
                width = Math.max(minSize, width);
                height = Math.max(minSize, height);

                x = Math.max(0, Math.min(x, this.canvasWidth - width));
                y = Math.max(0, Math.min(y, this.canvasHeight - height));
                width = Math.min(width, this.canvasWidth - x);
                height = Math.min(height, this.canvasHeight - y);

                this.cropRect = { x: Math.round(x), y: Math.round(y), width: Math.round(width), height: Math.round(height) };

            } else if (this.isDraggingCrop) {
                const dx = mouseX - this.startCropX;
                const dy = mouseY - this.startCropY;

                if (this.cropRect.width === 0 && this.cropRect.height === 0) {
                    // Drawing a new selection
                    width = Math.abs(dx);
                    height = Math.abs(dy);
                    x = Math.min(this.startCropX, mouseX);
                    y = Math.min(this.startCropY, mouseY);

                    // Constrain new selection to canvas bounds
                    x = Math.max(0, x);
                    y = Math.max(0, y);
                    width = Math.min(width, this.canvasWidth - x);
                    height = Math.min(height, this.canvasHeight - y);

                    this.cropRect = { x: Math.round(x), y: Math.round(y), width: Math.round(width), height: Math.round(height) };
                } else {
                    // Moving existing selection
                    let newX = this.cropRect.x + dx;
                    let newY = this.cropRect.y + dy;

                    // Constrain movement to canvas bounds
                    newX = Math.max(0, Math.min(newX, this.canvasWidth - this.cropRect.width));
                    newY = Math.max(0, Math.min(newY, this.canvasHeight - this.cropRect.height));

                    this.cropRect.x = Math.round(newX);
                    this.cropRect.y = Math.round(newY);
                }
                this.startCropX = mouseX; // Update start position for next move event
                this.startCropY = mouseY;
            }
        },

        onCropAreaMouseUp() {
            if (!this.isCropMode) return;
            this.isDraggingCrop = false;
            this.isResizingCrop = false;
            this.activeHandle = null;
            // Ensure crop box is not negative (can happen if dragged too fast)
            if (this.cropRect.width < 0) this.cropRect.width = 0;
            if (this.cropRect.height < 0) this.cropRect.height = 0;

            window.removeEventListener('mousemove', this.onCropAreaMouseMove);
            window.removeEventListener('mouseup', this.onCropAreaMouseUp);
        },

        applyCrop() {
            if (!this.currentImage.src || this.cropRect.width === 0 || this.cropRect.height === 0) {
                this.showMessage('Không có vùng cắt được chọn.', 'error');
                return;
            }

            this.showLoading();
            const tempCanvas = document.createElement('canvas');
            const tempCtx = tempCanvas.getContext('2d');

            // The cropRect already holds coordinates in canvas pixels,
            // which are the same as currentImage's internal pixel dimensions.
            const cropX = this.cropRect.x;
            const cropY = this.cropRect.y;
            const cropWidth = this.cropRect.width;
            const cropHeight = this.cropRect.height;

            tempCanvas.width = cropWidth;
            tempCanvas.height = cropHeight;

            // Draw the cropped portion of the CURRENTLY transformed image
            tempCtx.drawImage(this.currentImage, cropX, cropY, cropWidth, cropHeight, 0, 0, cropWidth, cropHeight);

            this.currentImage.src = tempCanvas.toDataURL(); // Update currentImage with the cropped version
            this.currentImage.onload = () => {
                this.originalImage.src = tempCanvas.toDataURL(); // Also update originalImage for future resets
                this.originalImageDimensions = { width: tempCanvas.width, height: tempCanvas.height }; // Update original dimensions
                this.drawImageOnCanvas(this.currentImage, true); // Redraw canvas with the new cropped image
                this.imageData = this.ctx.getImageData(0, 0, this.$refs.canvas.width, this.$refs.canvas.height); // Update imageData for filters
                this.hideLoading();
                this.showMessage('Đã cắt ảnh thành công!', 'success');
                this.toggleCropMode(false); // Exit crop mode after applying
                this.cropRect = { x: 0, y: 0, width: 0, height: 0 }; // Reset crop rect for next time
            };
        },

        cancelCrop() {
            this.cropRect = { ...this.initialCropRect }; // Restore initial crop rect
            this.showMessage('Đã hủy thao tác cắt ảnh.', 'info');
            this.toggleCropMode(false); // Exit crop mode
        },

        // --- Save Image ---
        saveImage() {
            if (!this.currentImage.src) {
                this.showMessage('Không có ảnh để lưu.', 'error');
                return;
            }
            const link = document.createElement('a');
            link.download = 'edited-image.png';
            link.href = this.$refs.canvas.toDataURL('image/png');
            link.click();
            this.showMessage('Ảnh đã được lưu!', 'success');
        },

        // --- Lifecycle Hooks ---
        mounted() {
            // Add resize listener to redraw canvas if parent size changes
            window.addEventListener('resize', () => {
                if (this.currentImage.src) {
                    this.drawImageOnCanvas(this.currentImage);
                    if (this.isCropMode) {
                        // Re-initialize cropRect to fit new canvas size if it was full size
                        if (this.cropRect.x === 0 && this.cropRect.y === 0 && this.cropRect.width === this.initialCropRect.width && this.cropRect.height === this.initialCropRect.height) {
                             this.cropRect = {
                                x: 0,
                                y: 0,
                                width: this.canvasWidth,
                                height: this.canvasHeight
                            };
                        }
                        this.updateCropOverlay(); // Update crop overlay position/size based on new canvas dimensions
                    }
                }
            });
        }
    }
};
</script>

<style scoped>
/* Scoped styles ensure they only apply to this component */
.fill-height {
    height: 100vh; /* Make container fill viewport height */
}

/* Custom button gradient for 'Browse files' */
.btn-grad {
    background-image: linear-gradient(
        to right,
        #1a2980 0%,
        #26d0ce 51%,
        #1a2980 100%
    );
    padding: 10px 20px;
    text-align: center;
    text-transform: uppercase;
    transition: 0.5s;
    font-weight: bold;
    background-size: 200% auto;
    color: #fff !important;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    border-radius: 35px;
    font-size: 16px;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
}

.btn-grad:hover {
    background-position: right center;
    color: #fff;
    text-decoration: none;
    transform: scale(1.05);
}

/* Animation for the cloud icon */
@keyframes bounce {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-10px);
    }
}
.bounce-animation {
    animation: bounce 1.5s infinite;
}

/* Loading Overlay */
.loading-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
    color: white;
    border-radius: inherit; /* Inherit border-radius from parent card */
}

/* Crop Overlay Styles */
.crop-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    /* No pointer-events: none; here, as we want to capture events on the overlay */
}

.crop-area-box {
    position: absolute;
    border: 2px dashed #00f; /* Blue dashed border */
    box-sizing: border-box;
    cursor: move; /* Cursor for dragging the box */
}

.crop-handle {
    position: absolute;
    width: 12px;
    height: 12px;
    background: #00f;
    border: 1px solid #fff;
    border-radius: 50%;
    z-index: 2; /* Ensure handles are above masks */
}
/* Specific handle cursors */
.crop-handle.nw { top: -6px; left: -6px; cursor: nwse-resize; }
.crop-handle.n { top: -6px; left: 50%; transform: translateX(-50%); cursor: ns-resize; }
.crop-handle.ne { top: -6px; right: -6px; cursor: nesw-resize; }
.crop-handle.e { top: 50%; right: -6px; transform: translateY(-50%); cursor: ew-resize; }
.crop-handle.se { bottom: -6px; right: -6px; cursor: nwse-resize; }
.crop-handle.s { bottom: -6px; left: 50%; transform: translateX(-50%); cursor: ns-resize; }
.crop-handle.sw { bottom: -6px; left: -6px; cursor: nesw-resize; }
.crop-handle.w { top: 50%; left: -6px; transform: translateY(-50%); cursor: ew-resize; }

.overlay-mask {
    background-color: rgba(0, 0, 0, 0.5); /* Semi-transparent black for outside crop area */
    position: absolute;
    z-index: 1; /* Below handles, above canvas */
}

/* Ensure canvas takes maximum space within its card */
#editorCanvas {
    object-fit: contain; /* Scales image down to fit, maintaining aspect ratio */
    background-color: transparent; /* Ensure canvas background is transparent so card background shows */
}

.relative {
    position: relative;
}
.overflow-hidden {
    overflow: hidden;
}
.max-w-full {
    max-width: 100%;
}
.max-h-full {
    max-height: 70%;
}
.block {
    display: block;
}
</style>
