<i18n>
    {
        "en": {
            "Pause": "Pause",
            "Play": "Play",
            "Close": "Close",
            "Watermark Images": "Watermark Images",
            "Watermark Video": "Watermark Video",
            "All": "All",
            "image": "image",
            "video": "video",
            "Download Video": "Download Video",
            "hi":"Welcome"
            
        },
        "cn": {
            "Pause": "暂停",
            "Play": "播放",
            "Close": "关闭",
            "Watermark Images": "水印影像",
            "Watermark Video": "水印视频",
            "All":"所有",
            "image":"图片",
            "video":"视频",
            "Download Video": "下载视频",
            "hi":"你好"
            
            
        },
        "vi": {
            "Pause": "Dừng",
            "Play": "Phát",
            "Close": "Đóng",
            "Watermark Images": "Watermark Hình ảnh",
            "Watermark Video": "Watermark Video",
            "All":"Tất cả",
            "image":"Hình ảnh",
            "video":"Video",
            "Download Video": "Tải video",
            "hi":"Xin chào"
        }
    }
</i18n>
<template>
    <v-container fluid>
        <auth></auth>
        <VfaAppFlow v-show="false" ref="AppFlow" appCode="camera"  @sendAppFlow="handleAppFlow"></VfaAppFlow>
        <v-card outlined class="mx-auto">
            <v-card-title class="d-flex justify-space-between" :class="{ fixedHeader: !overlay && !dialogIframeWm }">
                <div>
                    
                    <v-btn-toggle dense style="color: white">
                        <v-btn outlined style="border-color: rgb(0 0 0 / 18%) !important;" color="success" @click="filterType = 'all'">
                            {{$t('All')}} <span class="error--text">( {{ photosData.length }} )</span>
                        </v-btn>
                        <v-btn outlined style="border-color: rgb(0 0 0 / 18%) !important;" color="orange" @click="filterType = 'photo'">
                            {{$t('image')}} <span class="error--text">( {{ photoCount }} )</span>
                        </v-btn>
                        <v-btn outlined style="border-color: rgb(0 0 0 / 18%) !important;" color="blue" @click="filterType = 'video'">
                            {{$t('video')}} <span class="error--text">( {{ videoCount }} )</span>
                        </v-btn>
                    </v-btn-toggle>
                </div>
                <div> 
                    <v-btn color="warning" small @click="openDialogIframeWm()">
                        <v-icon>mdi-folder-multiple-image</v-icon> {{$t('Watermark Images')}}
                    </v-btn>
                    
                </div>
            </v-card-title>
            <v-divider></v-divider>
            <v-container fluid>
                <v-overlay :value="overlay" opacity="1" color="white">
                    <v-row>
                        <v-col class="align-center text-center pt-0">
                            <v-btn class="mb-3" color="error" @click="closeOverlay()">
                                {{$t("Close")}}
                            </v-btn> </br>
                            <div v-if="preview.type === 'photo'"
                            @click="closeOverlay()"
                            @contextmenu.prevent
                            id="customPreviewHolder"
                            :style="{ 
                                backgroundImage: `url(${previewPhotoComp})`, 
                                transform: `rotate(${preview.deg}deg)`,
                                filter: `brightness(${brightness}%) contrast(${contrast}%)`
                            }">
                            
                            <span
                            v-for="(topValue, idx) in [15, 50, 85]"
                            :key="idx"
                            :style="{
                                position: 'absolute',
                                color: 'transparent',
                                fontSize: '18px',
                                width: '100%',
                                top: topValue + '%',
                                left: '50%',
                                transform: 'translate(-50%, -50%)',
                                webkitTextStroke: '1px rgb(255 255 255 / 25%)',
                                textShadow: '0 5px 9px black',
                                textAlign: 'center',
                            }"
                            >
                            {{ activeUser.location.toUpperCase() }} - {{ activeUser.dept }} -
                            {{ activeUser.empno }} - {{ activeUser.name }}
                        </span>
                    </div>
                    <div v-else-if="preview.type === 'video'" style="position: relative">
                        <div @contextmenu.prevent style="position: relative; display: inline-block; max-width: 90%; max-height: 90vh;">
                            <video ref="videoPlayer" :src="previewPhotoComp" @loadeddata="setDuration" @canplaythrough="setDuration" @timeupdate="updateProgress" style="max-width: 90%; max-height: 90vh;">
                            </video>
                            <span
                            v-for="(topValue, idx) in [15, 50, 85]"
                            :key="idx"
                            :style="{
                                position: 'absolute',
                                color: 'transparent',
                                fontSize: '18px',
                                width: '100%',
                                top: topValue + '%',
                                left: '50%',
                                transform: 'translate(-50%, -50%)',
                                webkitTextStroke: '1px rgb(255 255 255 / 25%)',
                                textShadow: '0 5px 9px black',
                                textAlign: 'center',
                            }"
                            >
                            {{ activeUser.location.toUpperCase() }} - {{ activeUser.dept }} -
                            {{ activeUser.empno }} - {{ activeUser.name }}
                        </span>
                        <v-progress-linear :value="progressVideo" @click="seekVideoOnClick" step="0.1" height="10" color="blue" style="position: absolute; bottom: 0; left: 5%; right: 0; z-index: 10; max-width: 90%;"></v-progress-linear>
                    </div>
                </div>
                
                <v-btn color="primary" fab v-show="nav.prev" icon @click="previewNav('prev')">
                    <v-icon>mdi-arrow-left-thick</v-icon>
                </v-btn>
                
                <v-btn v-if="preview.type === 'video'" color="primary" fab icon @click="backVideoSeconds(5)">
                    -5s
                </v-btn>
                <v-btn color="primary" v-if="preview.type === 'video'" @click="togglePlay">{{ isPlaying ? $t('Pause') : $t('Play') }}</v-btn>
                <v-btn v-if="preview.type === 'video'" color="primary" fab icon @click="skipVideoSeconds(5)">
                    +5s
                </v-btn>
                
                <span v-if="preview.type === 'video'" style="color: black">{{ currentTimeDisplay }} / {{ timeVideoDisplay }}</span>
                
                <v-btn v-if="preview.type === 'photo'" color="primary" fab icon @click="rotatePhoto(preview.index, 'left')">
                    <v-icon>mdi-rotate-left</v-icon>
                </v-btn>
                
                <v-btn v-if="preview.type === 'photo'" color="primary" fab icon @click="rotatePhoto(preview.index, 'right')">
                    <v-icon>mdi-rotate-right</v-icon>
                </v-btn>
                
                <v-btn color="primary" fab v-show="nav.next" icon @click="previewNav('next')">
                    <v-icon>mdi-arrow-right-thick</v-icon>
                </v-btn> <br>
                
                <v-slider
                v-if="isEditMode && preview.type === 'photo'"
                v-model="brightness"
                min="0"
                max="200"
                label="Brightness"
                label-color="black"
                color="orange" 
                track-color="grey darken-1"
                class="mb-3"
                hide-details
                style="margin-left: 22%; width: 50%"
                ></v-slider>
                
                <v-slider
                v-if="isEditMode && preview.type === 'photo'"
                v-model="contrast"
                min="0"
                max="200"
                step="1"
                label="Contrast"
                color="teal" 
                track-color="grey darken-1"
                class="mb-3"
                hide-details
                style="margin-top: -10px; margin-left: 22%; width: 50%"
                ></v-slider>
                
                <v-btn v-if="!isEditMode" dense color="primary" @click="openEdit()">
                    <v-icon>mdi-pencil</v-icon>
                    Chỉnh sửa
                </v-btn>
                <v-btn v-if="isEditMode" dense color="primary" @click="saveEditImg()">
                    save
                </v-btn>
            </v-col>
        </v-row>
    </v-overlay>
    
    <v-row>
        <template v-if="!loaded">
            <v-col v-for="(i, index) in 6" :key="index">
                <v-skeleton-loader class="mx-auto" max-width="300" type="card"></v-skeleton-loader>
            </v-col>
        </template>
        
        <v-col lg="3" v-for="(media, index) in renderPhoto" :key="index">
            <div style="position: relative;">
                <div v-if="media.type === 'photo'"
                id="photoListingHolder"
                @contextmenu.prevent
                :class="(media.deg === 90 || media.deg === 270) ? 'ngang' : 'doc'"
                :style="`transform: rotate(${media.deg}deg); background-image: url(${media.newUrl});`"
                @click="togglePreview(index, media.newUrl, media.deg, 'photo')">
                
                <span
                v-for="(topValue, idx) in [15, 50, 85]"
                :key="idx"
                :style="{
                    position: 'absolute',
                    color: 'transparent',
                    fontSize: '18px',
                    width: '100%',
                    top: topValue + '%',
                    left: '50%',
                    transform: 'translate(-50%, -50%)',
                    webkitTextStroke: '1px rgb(255 255 255 / 25%)',
                    textShadow: '0 5px 9px black',
                    textAlign: 'center',
                }"
                >
                {{ activeUser.location.toUpperCase() }} - {{ activeUser.dept }} -
                {{ activeUser.empno }} - {{ activeUser.name }}
            </span>
            
        </div>
        <div v-else-if="media.type === 'video'"
        id="videoListingHolder"
        style="position: relative; overflow: hidden;">
        <v-icon style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); color: rgb(255, 255, 255); font-size: 66px;" dark>mdi-play-circle-outline</v-icon>
        <video :src="media.newUrl"
        @contextmenu.prevent
        style="width: 100%; height: 30vh; object-fit: cover;"
        @click="togglePreview(index, media.newUrl, media.deg, 'video', media.time_video)">
    </video>
    <span
    v-for="(topValue, idx) in [15, 50, 85]"
    :key="idx"
    :style="{
        position: 'absolute',
        color: 'transparent',
        fontSize: '18px',
        width: '100%',
        top: topValue + '%',
        left: '50%',
        transform: 'translate(-50%, -50%)',
        webkitTextStroke: '1px rgb(255 255 255 / 25%)',
        textShadow: '0 5px 9px black',
        textAlign: 'center',
    }"
    >
    {{ activeUser.location.toUpperCase() }} - {{ activeUser.dept }} -
    {{ activeUser.empno }} - {{ activeUser.name }}
</span>
</div>
<v-icon class="map_icon" @click="showMap(media.pos)" dark>mdi-map-marker-alert</v-icon>
<!-- <input class="item_checkbox" type="checkbox" v-model="media.selected" @change="toggleSelect(index, $event)"> -->
</div>

<div style="display: flex; justify-content: space-around;">
    <v-btn small v-if="media.type === 'video'" @click="wmVideo(media.newUrl)" color="warning">
        <v-icon>mdi-folder-multiple-image</v-icon> {{ $t('Watermark Video') }}
    </v-btn>
    <a v-if="media.type === 'video' && media.download_link_wm" :href="media.download_link_wm" download target="_blank">{{ $t('Download Video') }}</a>
</div>
</v-col>
</v-row>

<v-snackbar v-model="snackBar" right bottom color="deep-purple accent-4" elevation="24">
    {{ snackBarText }}
</v-snackbar>
</v-container>
</v-card>


<v-dialog v-model="dialogIframeWm" fullscreen>
    <v-card>
        <v-toolbar dense dark color="blue">
            <v-toolbar-title>WM</v-toolbar-title>
            <v-spacer></v-spacer>
            <v-toolbar-items>
                <v-btn icon dark @click="dialogIframeWm = false">
                    <v-icon>mdi-close</v-icon>
                </v-btn>
            </v-toolbar-items>
        </v-toolbar>
        
        <v-card-text class="mt-3" >
            <iframe :src="iframeUrl" width="100%" style="height: 88vh; border: none;"></iframe>
        </v-card-text>
    </v-card>
</v-dialog>

</v-container>
</template>

<script>
import auth from '~/components/auth';
import VfaAppFlow from "../../../@global-component/vfa-updated"; //vfa-app-flow
export default {
    layout: 'defaultD',
    name: 'download',
    components: {VfaAppFlow, auth},
    data() {
        return {
            storageApi: 'http://gmo021.cansportsvg.com/api/storage/app/',
            msgApi: 'http://gmo021.cansportsvg.com/api/msg-center/sendOutMsg',
            api: 'http://gmo021.cansportsvg.com/api/camera-api/',
            
            brightness: 100, 
            contrast: 100, 
            
            dialogIframeWm: false,
            iframeUrl: '',
            loaded: false,
            snackBar: false,
            snackBarText: null,
            activeUser: {},
            postId: null,
            postData: null,
            photosData: [],
            imgTransition: false,
            preview: {
                index: null,
                url: '',
                deg: 0,
                type: '',
            },
            overlay: false,
            nav: {
                next: true,
                prev: false,
            },
            declineReason: null,
            dataAppFlow: [], 
            filterType: 'all',
            
            isPlaying: false,
            time_video: 0,
            progressVideo: 0,
            currentTime: 0,
            duration: 0,
            checkboxViewMode: true,
            isEditMode: false,
        } 
    },
    methods: {
        saveEditImg(){
            let confirmSave = confirm("Confirm save changes? \n Xác nhận lưu \n 確認儲存變更?");
            if (!confirmSave) return;
            let params = {
                index: this.preview.index,
                pid: this.postId,
                photo: this.previewPhotoComp,
                brightness: this.brightness,
                contrast: this.contrast,
            }
            this.$axios.post(this.api + 'saveEditImg', params).then(res => {
                if (res.status === 200) {
                    this.closeOverlay();
                    this.getDataById();
                }
            }).catch(err => {
                this.showSnackBar(err, 3000);
            })
        },
        openEdit() {
            this.isEditMode = true; // Hiển thị component edit.vue
        },
        
        togglePlay() {
            const video = this.$refs.videoPlayer;
            if (this.isPlaying) {
                video.pause();
            } else {
                video.play();
            }
            this.isPlaying = !this.isPlaying;
        },
        
        updateProgress() {
            const video = this.$refs.videoPlayer;
            this.currentTime = video.currentTime;
            this.progressVideo = (video.currentTime / this.duration) * 100;
        },
        setDuration() {
            // Đặt thời lượng video bằng giá trị trong dữ liệu time_video
            this.duration = this.preview.time_video || 0;
        },
        formatTime(time) {
            const minutes = Math.floor(time / 60) || 0;
            const seconds = Math.floor(time % 60) || 0;
            return `${minutes}:${seconds < 10 ? '0' : ''}${seconds}`;
        },
        
        skipVideoSeconds(seconds) {
            const video = this.$refs.videoPlayer;
            video.currentTime = Math.min(video.currentTime + seconds, video.duration); 
        },
        backVideoSeconds(seconds) {
            const video = this.$refs.videoPlayer;
            video.currentTime = Math.max(video.currentTime - seconds, 0);
        },
        
        seekVideoOnClick(event) {
            const video = this.$refs.videoPlayer;
            // Lấy vị trí click theo chiều ngang của thanh tiến trình 
            const clickX = event.offsetX;
            // Tính toán độ dài toàn bộ của thanh tiến trình
            const progressBarWidth = event.target.offsetWidth;
            // Tính phần trăm vị trí click
            const percentage = (clickX / progressBarWidth) * 100;
            // Tính thời gian mới dựa trên phần trăm vị trí click
            const newTime = (percentage / 100) * this.duration;
            // Cập nhật thời gian cho video và giá trị của progress bar
            video.currentTime = newTime;
            this.currentTime = newTime;
            this.progressVideo = percentage;
            
            // console.log("percentage:", percentage, "newTime:", newTime);
        },
        
        
        
        downloadVideo(url) {
            console.log("url video", url);
            
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', 'video.mp4');
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            console.log("Đã tải video:", url);
            
        },
        handleIframeMessage(event) {
            // Kiểm tra xem thông điệp có phải từ iframe và có type là 'closeDialog'
            if (event.data && event.data.type === 'closeDialog') {
                this.dialogIframeWm = false; // Đóng v-dialog
            }
        },
        wmVideo(url) {
            console.log("url", url);
            
            let shortUrlVideo = url.split("camera-storage/")[1]; 
            console.log("shortUrlVideo", shortUrlVideo);
            
            this.iframeUrl = `http://gmo021.cansportsvg.com/ps/wm/dashboard-camera?folder=${shortUrlVideo}&type=video&name=${this.activeUser.name}&empno=${this.activeUser.empno}&highDept=${this.activeUser.high_dept}&dept=${this.activeUser.dept}&location=${this.activeUser.location}`;
            console.log("this.iframeUrl", this.iframeUrl);
            
            this.dialogIframeWm = true;
        },
        openDialogIframeWm() { 
            let folderImg = this.postData.ori_folder;
            console.log("folderImg", folderImg);
            
            // Gán URL động vào iframeUrl
            this.iframeUrl = `http://gmo021.cansportsvg.com/ps/wm/dashboard-camera?folder=${folderImg}&type=photo&name=${this.activeUser.name}&empno=${this.activeUser.empno}&highDept=${this.activeUser.high_dept}&dept=${this.activeUser.dept}&location=${this.activeUser.location}`;
            console.log("this.iframeUrl", this.iframeUrl);
            
            this.dialogIframeWm = true;
        },
        
        handleAppFlow(appFlow) {
            this.dataAppFlow = appFlow.map((item, index) => ({
                level: "level" + (index + 1),
                managers: item.managers.map((x) => {
                    return {
                        email: x.email,
                        empno: x.empno,
                        name: x.name,
                        dept: x.dept_code,
                    };
                }),
            }));
            this.listMailPs = this.dataAppFlow
            .filter(item => item.level === "level2")
            .flatMap(item => item.managers.map(manager => manager.email));
            this.getDataById();
            
        },
        async getDataById() {
            let params = {
                pid: this.postId,
                dept: this.activeUser.dept
            }
            await this.$axios.post(this.api + 'getDataById', params).then(res => {
                if (res.status === 200) {
                    this.postData = res.data;
                    
                    // kiểm tra user có bằng pid không?
                    if (!(this.postData.dept === this.activeUser.dept ||  this.dataAppFlow && 
                    this.dataAppFlow.some(level => 
                    level.managers.some(manager => 
                    manager.dept.includes(this.postData.dept) && 
                    manager.empno === this.activeUser.empno))) ) {
                        alert(`Unable to access this page.\nPlease access account. ${this.postData.empno} or account with the same department '${this.postData.dept}' to continue. \nRedirecting to home page... \n\nBạn không được phép truy cập vào trang này \nVui lòng truy cập tài khoản ${this.postData.empno} hoặc tài khoản cùng bộ phận '${this.postData.dept}' để tiếp tục. \n Chuyển hướng về trang đăng nhập...`);
                        
                        const pid = this.$route.query.pid;  
                        if (pid) {
                            this.$router.push({ path: '/', query: { pid: pid } });
                        } else {
                            this.$router.push('/camera/admin'); 
                        }
                        return;
                    }
                    let filteredPhotos = JSON.parse(this.postData.ps_data).filter(photo => photo.selected === true);
                    
                    this.$set(this, 'photosData', filteredPhotos);
                    this.snackBar = false;
                    this.loaded = true;
                } 
            }).catch(err => {
                this.showSnackBar(err, 3000);
            })
        },
        
        async checkVideoExistence() {
            console.log("Checking video existence...");
            
            if (this.videoCount > 0) {
                console.log("Video count:", this.videoCount);
                
                const videoUrls = this.photosData
                .filter(item => item.type === 'video')
                .map(item => item.url); // Lấy url của các video
                
                try {
                    const params = { urls: videoUrls };
                    const response = await this.$axios.post(this.api + 'checkExistInTblWMVideo', params);
                    
                    console.log("API response:", response.data);
                    
                    // Cập nhật photosData với giá trị watermarked và download_link_wm
                    response.data.forEach(videoData => {
                        let photoItem = this.photosData.find(item => item.url === videoData.url);
                        
                        if (photoItem) {
                            // Thêm watermarked và download_link_wm vào đối tượng tương ứng
                            this.$set(photoItem, 'watermarked', videoData.watermarked);
                            this.$set(photoItem, 'download_link_wm', videoData.download_link_wm);
                        }
                    });
                    
                    console.log("Updated photosData:", this.photosData);
                } catch (error) {
                    console.error("Error checking video existence:", error);
                }
            }
        },
        
        showSnackBar(msg, timeout) {
            let t = (timeout) ? timeout : 3000;
            this.snackBar = true;
            this.snackBarText = msg;
            setTimeout(() => {
                this.snackBar = false;
                this.snackBarText = null;
            }, t);
        },
        toggleSelect(index, event) {
            this.$set(this.photosData[index], 'selected', event.target.checked);
            // this.$forceUpdate;
        },
        checkAll() {
            this.photosData.filter(x => x.selected = true);
            // this.$forceUpdate();
        },
        unCheckAll() {
            this.photosData.filter(x => x.selected = false);
            // this.$forceUpdate();
        },
        togglePreview(index, url, deg, type, time_video) {
            this.preview.index = index;
            this.preview.url = url;
            this.preview.deg = deg;
            this.preview.type = type;
            this.preview.time_video = time_video;
            this.overlay = true;
            this.animatePreview();
        },
        animatePreview() {
            this.imgTransition = false;
            setTimeout(() => {
                this.imgTransition = true;
            }, 200);
        },
        closeOverlay() {
            this.overlay = false;
            
            this.isPlaying = false;
            this.currentTime = 0;
            this.currentTimeDisplay = '0:00';
            this.progressVideo = 0;
            
        },
        previewNav(action) {
            this.isPlaying = false;
            this.currentTime = 0;
            this.currentTimeDisplay = '0:00';
            this.progressVideo = 0;
            
            if (action === 'prev') {
                this.preview.index = Math.max(0, this.preview.index - 1);
            } else {
                this.preview.index = Math.min(this.renderPhoto.length - 1, this.preview.index + 1);
            }
            this.preview.type = this.renderPhoto[this.preview.index].type;
            this.animatePreview();
        },
        
        rotatePhoto(index, direction) {
            let degs = [0, 90, 180, 270];
            let _d = this.renderPhoto[index].deg || 0; // Đảm bảo giá trị mặc định cho deg
            let thisIndex = degs.indexOf(_d);
            
            if (direction === 'left') {
                thisIndex = thisIndex > 0 ? thisIndex - 1 : 3;
            } else {
                thisIndex = thisIndex < 3 ? thisIndex + 1 : 0;
            }
            
            _d = degs[thisIndex];
            this.$set(this.renderPhoto[index], 'deg', _d); 
            
            if (this.preview.index === index) {
                this.preview.deg = _d;
            }
        },
        
        
        showMap(pos) {
            let mUrl = `https://www.google.com/maps/search/?api=1&query=${pos.lat},${pos.long}`;
            window.open(mUrl);
        },
        
        
        async notifyDept(msg) {
            let deptCode = this.postData.dept;
            let data = {
                token: null,
                target: 'VG-EXPAT-' + deptCode,
                body: msg,
                photoUrl: null,
                msg_subject: 'VG Photo review',
                msg_type: 'm',
                msg_method: 'both',
            };
            await this.$axios.post(this.msgApi, data).then(res => {
                if (res.status === 200) {
                    console.log(res.data);
                } else {
                    alert("error: " + res.status);
                }
            }).catch(err => {
                alert('MsgCenterErr: ' + err);
            })
        },
        getFullDate() {
            var date = new Date();
            var dateStr =
            date.getFullYear() + "-" +
            ("00" + (date.getMonth() + 1)).slice(-2) + "-" +
            ("00" + date.getDate()).slice(-2) + " " +
            ("00" + date.getHours()).slice(-2) + ":" +
            ("00" + date.getMinutes()).slice(-2) + ":" +
            ("00" + date.getSeconds()).slice(-2);
            return dateStr;
        },
        
    }, 
    computed: {
        currentTimeDisplay() {
            return this.formatTime(this.currentTime);
        },
        timeVideoDisplay() {
            return this.formatTime(this.duration);
        },
        durationDisplay() {
            return this.formatTime(this.duration);  // Hiển thị thời gian tổng của video
        },
        photoCount() {
            return this.photosData.filter(item => item.type === 'photo').length;
        },
        videoCount() {
            return this.photosData.filter(item => item.type === 'video').length;
        },
        renderPhoto() {
            if (this.filterType === 'all') {
                return this.photosData; 
            } else if (this.filterType === 'photo') {
                return this.photosData.filter(item => item.type === 'photo');
            } else if (this.filterType === 'video') {
                return this.photosData.filter(item => item.type === 'video');
            }
        },
        previewPhotoComp() {
            if (this.renderPhoto.length) {
                if (this.preview.type === 'photo') {
                    return this.renderPhoto[this.preview.index].newUrl;
                } else if (this.preview.type === 'video') {
                    return this.renderPhoto[this.preview.index].newUrl;
                }
            } else {
                return null;
            }
        },
        
        checkedPhotoComp() {
            return this.renderPhoto.filter(x => x.selected).length;
        },
        logComp() {
            return {
                who: this.activeUser.username,
                when: this.getFullDate(),
                reason: this.declineReason,
            }
        }
    },
    watch: {
        'preview.index': function (n, o) {
            this.nav.prev = (n === 0) ? false : true;
            this.nav.next = (n === (this.renderPhoto.length - 1)) ? false : true;
        },
        videoCount(newVal) {
            if (newVal > 0) {
                this.checkVideoExistence();
            }
        }
    },
    mounted() {
        this.activeUser = this.$session.get('camera');
        if (this.$route.query.pid) {
            this.postId = this.$route.query.pid;
            // this.getDataById();
            this.showSnackBar('Please wait for photo loading....', 20000);
        }
        let t = this;
        window.addEventListener('keydown', function (e) {
            if (e.keyCode === 37 && t.overlay && t.nav.prev) {
                t.previewNav('prev');
            }
        });
        window.addEventListener('keydown', function (e) {
            if (e.keyCode === 39 && t.overlay && t.nav.next) {
                t.previewNav('next');
            }
        });
        
        window.addEventListener('message', this.handleIframeMessage);
    },
    beforeDestroy() {
        // Hủy lắng nghe khi component bị hủy
        window.removeEventListener('message', this.handleIframeMessage);
    },
}
</script>


<style>
.p_item {
    border: 1px solid #f1f1f1;
    padding: 10px;
}

.map_icon {
    position: absolute !important;
    left: 6px;
    bottom: 6px;
    zoom: 1.5;
    color: #f1f1f1;
    opacity: 0.8;
}

.map_icon:hover {
    left: 10px;
    bottom: 10px;
    transform: scale(1.5);
    color: #ffffff;
    opacity: 1;
}

.item_checkbox {
    zoom: 2;
    position: absolute;
    right: 8px;
    bottom: 8px;
    border-radius: 0;
}

#customPreviewHolder {
    width: 50vw;
    height: 70vh;
    background-position: center;
    background-size: contain;
    background-repeat: no-repeat;
}

#photoListingHolder {
    width: 100%;
    height: 30vh;
    background-size: cover;
    background-position: initial;
    margin: 5px auto;
    overflow: hidden;
    transition: 2s;
}

#photoListingHolder.ngang:hover {
    transition: 2s;
    background-position: bottom;
}

#photoListingHolder.doc:hover {
    transition: 2s;
    background-position: bottom;
}
#videoListingHolder video {
    border: 3px solid #1bc900
}

.fixedHeader {
    position: fixed;
    top: 48px;
    left: 0;
    right: 0;
    z-index: 100; /* Đảm bảo phần tử nằm trên các phần tử khác */
    background-color: white; /* Đảm bảo nền không trong suốt */
    padding: 10px; /* Khoảng đệm cho phần tiêu đề */
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); /* Thêm bóng đổ để tách biệt */
}
label.v-label.theme--dark {
    color: orange !important;
}
</style>
