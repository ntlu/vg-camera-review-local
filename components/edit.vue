<template>
    <v-row>
        <v-col cols="3">
             <img :src="url" alt="Editing Image" />
            <v-card
            class="d-flex flex-column align-center justify-center"
            outlined
            @drop.prevent="onDrop"
            @dragover.prevent
            style="height: 70vh; background-color: #ffa5002b;"
            >
            <v-icon style="font-size: 5em" color="primary" id="spinX"
            >mdi-progress-download</v-icon
            >
            <v-card-text class="text-center">
                <p style="font-size: 20px; font-weight: bold;">Kéo và thả hình ảnh vào đây hoặc</p>
                <v-btn class="btn-grad" @click="$refs.fileInput.$refs.input.click()">Chọn file để tải lên</v-btn>
                <v-file-input
                ref="fileInput"
                accept="image/*"
                @change="onFileChange"
                prepend-icon="mdi-upload"
                class="custom-file-input"
                style="display: none;"
                />
            </v-card-text>
        </v-card>
    </v-col>
    <v-col cols="7">
        <div class="d-flex" style="height: 70vh; justify-content: center; border: 1px solid #333">
            <canvas  ref="canvas" id="canvas" style="max-width: 100%;"></canvas>
        </div>
    </v-col>
    <v-col cols="2">
        <v-row class="controls">
            <v-col cols="12">
                <v-slider
                v-model="contrast"
                min="0"
                max="200"
                label="Độ tương phản"
                @input="applyFilters"
                ></v-slider>
            </v-col>
            <v-col cols="12">
                <v-slider
                v-model="brightness"
                min="0"
                max="200"
                label="Độ sáng"
                @input="applyFilters"
                ></v-slider>
            </v-col>
            <v-col cols="12">
                <v-btn v-if="!isCropMode" @click="toggleCropMode">Cắt</v-btn>
                <v-btn v-if="isCropMode" @click="confirmCrop">Xác nhận cắt</v-btn> 
            </v-col>
            <v-btn color="primary" block @click="saveImage">Lưu</v-btn>
        </v-row>
    </v-col>
</v-row>
</template>

<script>
export default {
    props: {
    url: {
      type: String,
      required: true,
    },
  },
    data() {
        return {
            contrast: 100,
            brightness: 100,
            img: new Image(),
            originalImageData: null,
            isDragging: false,
            startX: 0,
            startY: 0,
            endX: 0,
            endY: 0,
            isCropMode: false,
        };
    },
    methods: {
        onFileChange(file) {
            if (!file) return;
            
            const reader = new FileReader();
            reader.onload = (e) => {
                this.img = new Image();
                this.img.src = e.target.result;
                this.img.onload = () => {
                    const maxHeight = window.innerHeight * 0.7;
                    const maxWidth = this.$refs.canvas.parentElement.clientWidth;
                    
                    let width = this.img.width;
                    let height = this.img.height;
                    
                    if (height > maxHeight || width > maxWidth) {
                        const heightRatio = maxHeight / height;
                        const widthRatio = maxWidth / width;
                        const ratio = Math.min(heightRatio, widthRatio);
                        width *= ratio;
                        height *= ratio;
                    }
                    
                    const canvas = this.$refs.canvas;
                    const ctx = canvas.getContext('2d');
                    canvas.width = width;
                    canvas.height = height;
                    ctx.drawImage(this.img, 0, 0, width, height);
                    this.originalImageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                };
            };
            reader.readAsDataURL(file);
        },
        
        onDrop(event) {
            const file = event.dataTransfer.files[0];
            if (file && file.type.startsWith("image/")) {
                this.onFileChange(file);
            } else {
                alert("Vui lòng thả một tập tin hình ảnh.");
            }
        },
        applyFilters() {
            const canvas = this.$refs.canvas;
            const ctx = canvas.getContext('2d');
            ctx.putImageData(this.originalImageData, 0, 0);
            let imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            let data = imageData.data;
            let contrastValue = this.contrast / 100;
            let brightnessValue = this.brightness - 100;
            
            for (let i = 0; i < data.length; i += 4) {
                data[i] = this.truncate(data[i] * contrastValue + brightnessValue);
                data[i + 1] = this.truncate(data[i + 1] * contrastValue + brightnessValue);
                data[i + 2] = this.truncate(data[i + 2] * contrastValue + brightnessValue);
            }
            ctx.putImageData(imageData, 0, 0);
        },
        truncate(value) {
            return Math.min(255, Math.max(0, value));
        },
        drawSelection() {
            const canvas = this.$refs.canvas;
            const ctx = canvas.getContext('2d');
            ctx.putImageData(this.originalImageData, 0, 0);
            ctx.strokeStyle = 'red';
            ctx.lineWidth = 1;
            ctx.strokeRect(this.startX, this.startY, this.endX - this.startX, this.endY - this.startY);
        },
        cropImage() {
            const canvas = this.$refs.canvas;
            const ctx = canvas.getContext('2d');
            const width = this.endX - this.startX;
            const height = this.endY - this.startY;
            const croppedImageData = ctx.getImageData(this.startX, this.startY, width, height);
            canvas.width = width;
            canvas.height = height;
            ctx.clearRect(0, 0, canvas.width, canvas.height); // Clear the canvas
            ctx.putImageData(croppedImageData, 0, 0);
            this.originalImageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        },
        confirmCrop() {
            this.cropImage();
            this.isCropMode = false;
        },
        saveImage() {
            const canvas = this.$refs.canvas;
            const ctx = canvas.getContext('2d');
            ctx.putImageData(this.originalImageData, 0, 0); // Ensure the original image data is restored
            const link = document.createElement('a');
            link.download = 'edited-image.png';
            link.href = canvas.toDataURL();
            link.click();
        },
        toggleCropMode() {
            this.isCropMode = !this.isCropMode;
        },
    },
    mounted() {
        this.$nextTick(() => {
            const canvas = this.$refs.canvas;
            canvas.addEventListener('mousedown', (e) => {
                if (this.isCropMode) {
                    this.isDragging = true;
                    this.startX = e.offsetX;
                    this.startY = e.offsetY;
                }
            });
            
            canvas.addEventListener('mousemove', (e) => {
                if (this.isDragging && this.isCropMode) {
                    this.endX = e.offsetX;
                    this.endY = e.offsetY;
                    this.drawSelection();
                }
            });
            
            canvas.addEventListener('mouseup', () => {
                if (this.isCropMode) {
                    this.isDragging = false;
                }
            });
        });
    },
};
</script>

<style scoped>
body, html {
    height: 100%;
    margin: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background-color: #f0f0f0;
}

.controls {
    margin-top: 20px;
}
.controls button, .controls input {
    margin: 5px;
}

.custom-file-input .v-input__slot {
    display: none;
}

.custom-file-input .v-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
}
#spinX {
    animation: spinX 5s linear infinite;
}

@keyframes spinX {
    from {
        transform: rotateY(0deg);
    }
    
    to {
        transform: rotateY(360deg);
    }
}

.btn-grad {
    background-image: linear-gradient(
    to right,
    #1a2980 0%,
    #26d0ce 51%,
    #1a2980 100%
    );
    padding: 27px 45px;
    text-align: center;
    text-transform: uppercase;
    transition: 0.5s;
    font-weight: bold;
    background-size: 200% auto;
    color: #fff !important;
    box-shadow: 0 0 20px #eee;
    border-radius: 69px;
    font-size: 21px;
    text-shadow: 1px 1px 3px #000;
    font-family: "Roboto", sans-serif;
}

.btn-grad:hover {
    background-position: right center;
    color: #fff;
    text-decoration: none;
    transform: scale(1.1);
}
</style>