<i18n>
    {
        "en": {
            "View mode": "View mode",
            "image": "Image",
            "All": "All",
            "Back": "Back",
            "Selected": "Selected",
            "Rotate left": "Rotate left",
            "Rotate right": "Rotate right",
            "Check All": "Check All",
            "Uncheck All": "Uncheck All",
            "Decline": "Decline",
            "Approve": "Approve",
            "Close": "Close",
            "Play": "Play",
            "Pause": "Pause",
            "hi":"Welcome" 
        },
        "cn": {
            "View mode": "查看模式",
            "image": "图片",
            "All": "全部",
            "Back":"返回",
            "Selected": "已选",
            "Rotate left": "向左旋转",
            "Rotate right": "向右旋转",
            "Check All": "全选",
            "Uncheck All": "取消全选",
            "Decline": "拒绝",
            "Approve": "批准",
            "Close": "关闭",
            "Play": "播放",
            "Pause": "暂停",
            "hi":"你好"
        },
        "vi": {
            "View mode": "Chế độ xem",
            "image": "Hình",
            "All": "Tất cả",
            "Back":"Quay lại",
            "Selected": "Đã chọn",
            "Rotate left": "Xoay trái",
            "Rotate right": "Xoay phải",
            "Check All": "Chọn tất cả",
            "Uncheck All": "Bỏ chọn tất cả",
            "Decline": "Từ chối",
            "Approve": "Phê duyệt",
            "Close": "Đóng",
            "Play": "Phát",
            "Pause": "Dừng",
            "hi":"Xin chào"
        }
    }
</i18n>

<template>
    <v-container fluid style="padding: 4px;">
        <auth></auth>
        <!-- <VfaAppFlow v-show="false" ref="AppFlow" appCode="camera" @sendAppFlow="handleAppFlow"></VfaAppFlow> -->
        <VfaAppFlow v-if="'empno' in activeUser" v-show="false" ref="AppFlow" appCode="camera" :empno="activeUser.empno"
            :location="activeUser.location" @sendAppFlow="handleAppFlow"></VfaAppFlow>

        <v-card outlined class="mx-auto">
            <v-card-title style="width: 100%"
                :class="{ 'pt-1': $vuetify.breakpoint.xs || $vuetify.breakpoint.sm, 'pt-5': !$vuetify.breakpoint.xs && !$vuetify.breakpoint.sm, 'fixedHeader': !overlay }">
                <v-col :cols="$vuetify.breakpoint.xs ? 12 : 6" class="pa-1">
                    <div class="d-flex"
                        :style="$vuetify.breakpoint.xs ? 'align-items: center; justify-content: space-between;' : 'align-items: center;'">
                        <div class="d-flex" style="align-items: center;">
                            <v-btn color="error" outlined x-small to="/" :fab="$vuetify.breakpoint.smAndDown">
                                <v-icon>mdi-arrow-left-bold</v-icon>
                                <span v-if="$vuetify.breakpoint.mdAndUp">{{ $t('Back') }}</span>
                            </v-btn>
                            <v-icon>mdi-account-eye-outline</v-icon>
                            <small class="ml-2"
                                :style="{ fontSize: $vuetify.breakpoint.xs ? '60%' : ($vuetify.breakpoint.sm ? '60%' : '100%') }">
                                {{ $t('Selected') }}:{{ checkedPhotoComp }}/{{ renderPhoto.length }}
                            </small>
                        </div>

                        <v-btn-toggle dense style="color: white" class="mx-2">
                            <v-btn :small="$vuetify.breakpoint.xs || $vuetify.breakpoint.sm" outlined :style="{
                                borderColor: 'rgb(0 0 0 / 18%) !important',
                                padding: $vuetify.breakpoint.xs || $vuetify.breakpoint.sm ? '0px 2px' : ''
                            }" color="success" @click="filterType = 'all'">
                                {{ $t('All') }} <span class="error--text">({{ photosData.length }})</span>
                            </v-btn>
                            <v-btn :small="$vuetify.breakpoint.xs || $vuetify.breakpoint.sm" outlined :style="{
                                borderColor: 'rgb(0 0 0 / 18%) !important',
                                padding: $vuetify.breakpoint.xs || $vuetify.breakpoint.sm ? '0px 2px' : ''
                            }" color="orange" @click="filterType = 'photo'">
                                {{ $t('image') }} <span class="error--text">({{ photoCount }})</span>
                            </v-btn>
                            <v-btn :small="$vuetify.breakpoint.xs || $vuetify.breakpoint.sm" outlined :style="{
                                borderColor: 'rgb(0 0 0 / 18%) !important',
                                padding: $vuetify.breakpoint.xs || $vuetify.breakpoint.sm ? '0px 2px' : ''
                            }" color="blue" @click="filterType = 'video'">
                                video <span class="error--text">({{ videoCount }})</span>
                            </v-btn>
                        </v-btn-toggle>
                    </div>
                </v-col>

                <v-col :cols="$vuetify.breakpoint.xs ? 12 : 6" class="py-1 d-flex"
                    :style="$vuetify.breakpoint.xs ? 'align-items: center; justify-content: space-between;' : 'align-items: center; justify-content: flex-end;'">
                    <div class="d-flex mr-2">
                        <small v-if="$vuetify.breakpoint.mdAndUp" class="ml-5">{{ $t('View mode') }}:</small>
                        <v-btn-toggle dense v-model="checkboxViewMode" mandatory>
                            <v-btn :small="$vuetify.breakpoint.xs || $vuetify.breakpoint.sm"
                                :style="{ padding: $vuetify.breakpoint.xs || $vuetify.breakpoint.sm ? '0px' : '' }">
                                <v-icon>mdi-view-dashboard-variant</v-icon>
                            </v-btn>
                            <v-btn :small="$vuetify.breakpoint.xs || $vuetify.breakpoint.sm"
                                :style="{ padding: $vuetify.breakpoint.xs || $vuetify.breakpoint.sm ? '0px' : '' }">
                                <v-icon>mdi-grid</v-icon>
                            </v-btn>
                        </v-btn-toggle>
                    </div>
                    <div class="d-flex">
                        <v-btn
                            :style="{ padding: $vuetify.breakpoint.xs || $vuetify.breakpoint.sm ? '0px 2px' : '', fontSize: $vuetify.breakpoint.xs || $vuetify.breakpoint.sm ? '8px' : '' }"
                            color="primary" :small="$vuetify.breakpoint.xs || $vuetify.breakpoint.sm"
                            @click="checkAll()">
                            <v-icon>mdi-checkbox-multiple-marked-outline</v-icon> {{ $t('Check All') }}
                        </v-btn>

                        <v-btn class="mx-1" :style="{
                            padding: $vuetify.breakpoint.xs || $vuetify.breakpoint.sm ? '0px 2px' : '', fontSize: $vuetify.breakpoint.xs || $vuetify.breakpoint.sm ? '8px' : ''
                        }" color="primary" :small="$vuetify.breakpoint.xs || $vuetify.breakpoint.sm"
                            @click="unCheckAll()">
                            <v-icon>mdi-checkbox-multiple-blank-outline</v-icon> {{ $t('Uncheck All') }}
                        </v-btn>

                        <v-btn :disabled="isReviewButtonDisabled(postData) || loading" :style="{
                            padding: $vuetify.breakpoint.xs || $vuetify.breakpoint.sm ? '0px 2px' : '', fontSize: $vuetify.breakpoint.xs || $vuetify.breakpoint.sm ? '8px' : ''
                        }" color="error" :small="$vuetify.breakpoint.xs || $vuetify.breakpoint.sm"
                            @click="declineThisForm()">
                            <v-icon>mdi-file-cancel-outline</v-icon> {{ $t('Decline') }}
                        </v-btn>
                    </div>
                </v-col>
            </v-card-title>
            <v-divider></v-divider>
            <v-container fluid style="background-color: #c5c5c5">
                <v-overlay :value="overlay" opacity="1" color="white">
                    <v-row class="rowOverlay">
                        <v-col class="align-center text-center pt-0">
                            <v-btn class="mb-3" v-if="preview.type === 'photo'" color="error" @click="closeOverlay()">
                                {{ $t("Close") }}
                            </v-btn> </br>
                            <div v-if="preview.type === 'photo'" @contextmenu.prevent id="customPreviewHolder"
                                :style="{ backgroundImage: `url(${previewPhotoComp})`, transform: `rotate(${preview.deg}deg)` }">
                                <span v-for="(topValue, idx) in [15, 50, 85]" :key="idx" :style="{
                                    position: 'absolute',
                                    color: 'transparent',
                                    fontSize: 'clamp(11px, 2.5vw, 18px)',
                                    width: '100%',
                                    top: topValue + '%',
                                    left: '50%',
                                    transform: 'translate(-50%, -50%)',
                                    WebkitTextStroke: '1px rgb(255 255 255 / 25%)',
                                    textShadow: '0 5px 9px black',
                                    textAlign: 'center',
                                }">
                                    {{ activeUser.location.toUpperCase() }} - {{ activeUser.dept }} -
                                    {{ activeUser.empno }} - {{ activeUser.name }}
                                </span>
                            </div>

                            <div v-else-if="preview.type === 'video'" style="position: relative">
                                <v-btn class="mb-3" color="error" @click="closeOverlay()">
                                    {{ $t("Close") }}
                                </v-btn> </br>
                                <div @contextmenu.prevent
                                    style="position: relative; display: inline-block; max-width: 90%; max-height: 90vh;">
                                    <video ref="videoPlayer" :src="previewPhotoComp" @loadeddata="setDuration"
                                        @canplaythrough="setDuration" @timeupdate="updateProgress"
                                        style="max-width: 90%; max-height: 90vh;">
                                    </video>
                                    <v-progress-linear :value="progressVideo" @click="seekVideoOnClick" step="0.1"
                                        height="10" color="blue"
                                        style="position: absolute; bottom: 0; left: 5%; right: 0; z-index: 10; max-width: 90%;"></v-progress-linear>
                                    <span v-for="(topValue, idx) in [15, 50, 85]" :key="idx" :style="{
                                        position: 'absolute',
                                        color: 'transparent',
                                        fontSize: 'clamp(11px, 2.5vw, 18px)',
                                        width: '100%',
                                        top: topValue + '%',
                                        left: '50%',
                                        transform: 'translate(-50%, -50%)',
                                        WebkitTextStroke: '1px rgb(255 255 255 / 25%)',
                                        textShadow: '0 5px 9px black',
                                        textAlign: 'center',
                                    }">
                                        {{ activeUser.location.toUpperCase() }} - {{ activeUser.dept }} -
                                        {{ activeUser.empno }} - {{ activeUser.name }}
                                    </span>
                                </div>
                            </div>

                            <v-btn color="primary" fab v-show="nav.prev" icon @click="previewNav('prev')">
                                <v-icon>mdi-arrow-left-thick</v-icon>
                            </v-btn>
                            <v-btn v-if="preview.type === 'video'" color="primary" fab icon
                                @click="backVideoSeconds(5)">
                                -5s
                            </v-btn>
                            <v-btn color="primary" v-if="preview.type === 'video'" @click="togglePlay">
                                <v-icon>{{ isPlaying ? 'mdi-pause' : 'mdi-play' }}</v-icon>
                            </v-btn>
                            <v-btn v-if="preview.type === 'video'" color="primary" fab icon
                                @click="skipVideoSeconds(5)">
                                +5s
                            </v-btn>
                            <span v-if="preview.type === 'video'" style="color: black">{{ currentTimeDisplay }}/{{
                                timeVideoDisplay }}</span>

                            <v-btn v-if="preview.type === 'photo'" color="primary" fab icon
                                @click="rotatePhoto(preview.index, 'left')">
                                <v-icon>mdi-rotate-left</v-icon>
                            </v-btn>

                            <v-btn v-if="preview.type === 'photo'" color="primary" fab icon
                                @click="rotatePhoto(preview.index, 'right')">
                                <v-icon>mdi-rotate-right</v-icon>
                            </v-btn>

                            <v-btn color="primary" fab v-show="nav.next" icon @click="previewNav('next')">
                                <v-icon>mdi-arrow-right-thick</v-icon>
                            </v-btn> <br>
                        </v-col>
                    </v-row>
                </v-overlay>

                <div v-if="checkboxViewMode === 0" class="grid"
                    :style="{ marginTop: $vuetify.breakpoint.xs ? '77px' : '40px' }">
                    <div class="grid-sizer"></div>
                    <template v-for="(media, index) in renderPhoto">
                        <div style="position: relative;">
                            <div @contextmenu.prevent :key="index" v-if="media.type === 'photo'" class="grid-item"
                                @click="togglePreview(index, media.newUrl, media.deg, 'photo')">
                                <img class="previewMedia" :src="media.newUrl" @dragstart.prevent @dragover.prevent />
                                <span v-for="(topValue, idx) in [15, 50, 85]" :key="idx" :style="{
                                    position: 'absolute',
                                    color: 'transparent',
                                    fontSize: 'clamp(11px, 2.5vw, 18px)',
                                    width: '100%',
                                    top: topValue + '%',
                                    left: '50%',
                                    transform: 'translate(-50%, -50%)',
                                    WebkitTextStroke: '1px rgb(255 255 255 / 25%)',
                                    textShadow: '0 5px 9px black',
                                    textAlign: 'center',
                                }">
                                    {{ activeUser.location.toUpperCase() }} - {{ activeUser.dept }} -
                                    {{ activeUser.empno }} - {{ activeUser.name }}
                                </span>
                                <v-icon class="map_icon" @click.stop="showMap(media.pos)"
                                    dark>mdi-map-marker-alert</v-icon>
                                <input class="item_checkbox" type="checkbox" v-model="media.selected"
                                    @change="toggleSelect(index, $event)" @click.stop>
                            </div>

                            <div v-else class="grid-item" style="position: relative; overflow: hidden;">
                                <v-icon
                                    style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); color: rgb(255, 255, 255); font-size: 80px;"
                                    dark>mdi-play-circle-outline</v-icon>
                                <video class="previewMedia" :src="media.newUrl"
                                    @click="togglePreview(index, media.newUrl, media.deg, 'video', media.time_video)"
                                    @contextmenu.prevent @dragstart.prevent @dragover.prevent></video>
                                <v-icon class="map_icon" @click="showMap(media.pos)" dark>mdi-map-marker-alert</v-icon>
                                <input class="item_checkbox" type="checkbox" v-model="media.selected"
                                    @change="toggleSelect(index, $event)">
                                <span v-for="(topValue, idx) in [15, 50, 85]" :key="idx" :style="{
                                    position: 'absolute',
                                    color: 'transparent',
                                    fontSize: 'clamp(11px, 2.5vw, 18px)',
                                    width: '100%',
                                    top: topValue + '%',
                                    left: '50%',
                                    transform: 'translate(-50%, -50%)',
                                    WebkitTextStroke: '1px rgb(255 255 255 / 25%)',
                                    textShadow: '0 5px 9px black',
                                    textAlign: 'center',
                                }">
                                    {{ activeUser.location.toUpperCase() }} - {{ activeUser.dept }} -
                                    {{ activeUser.empno }} - {{ activeUser.name }}
                                </span>
                            </div>
                        </div>
                    </template>
                </div>


                <v-row v-if="checkboxViewMode === 1" style="height: 100%;"
                    :style="{ marginTop: $vuetify.breakpoint.xs ? '60px' : '30px' }">
                    <v-col :cols="$vuetify.breakpoint.xs ? 6 : 3" v-for="(media, index) in renderPhoto" :key="index">
                        <div style="position: relative;">
                            <div v-if="media.type === 'photo'" id="photoListingHolderOrg" @contextmenu.prevent
                                :class="(media.deg === 90 || media.deg === 270) ? 'ngang' : 'doc'"
                                :style="`transform: rotate(${media.deg}deg); background-image: url(${media.newUrl});`"
                                @click="togglePreview(index, media.newUrl, media.deg, 'photo')">
                                <span v-for="(topValue, idx) in [15, 50, 85]" :key="idx" :style="{
                                    position: 'absolute',
                                    color: 'transparent',
                                    fontSize: 'clamp(11px, 2.5vw, 18px)',
                                    width: '100%',
                                    top: topValue + '%',
                                    left: '50%',
                                    transform: 'translate(-50%, -50%)',
                                    WebkitTextStroke: '1px rgb(255 255 255 / 25%)',
                                    textShadow: '0 5px 9px black',
                                    textAlign: 'center',
                                }">
                                    {{ activeUser.location.toUpperCase() }} - {{ activeUser.dept }} -
                                    {{ activeUser.empno }} - {{ activeUser.name }}
                                </span>
                            </div>
                            <div v-else-if="media.type === 'video'" style="position: relative; overflow: hidden;">
                                <v-icon
                                    style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); color: rgb(255, 255, 255); font-size: 80px;"
                                    dark>mdi-play-circle-outline</v-icon>
                                <video :src="media.newUrl" @contextmenu.prevent
                                    style="width: 100%; object-fit: cover; height: 30vh;"
                                    @click="togglePreview(index, media.newUrl, media.deg, 'video')">
                                </video>
                            </div>
                            <v-icon class="map_icon" @click="showMap(media.pos)" dark>mdi-map-marker-alert</v-icon>
                            <input class="item_checkbox" type="checkbox" v-model="media.selected"
                                @change="toggleSelect(index, $event)">
                            <span v-for="(topValue, idx) in [15, 50, 85]" :key="idx" :style="{
                                position: 'absolute',
                                color: 'transparent',
                                fontSize: 'clamp(11px, 2.5vw, 18px)',
                                width: '100%',
                                top: topValue + '%',
                                left: '50%',
                                transform: 'translate(-50%, -50%)',
                                WebkitTextStroke: '1px rgb(255 255 255 / 25%)',
                                textShadow: '0 5px 9px black',
                                textAlign: 'center',
                            }">
                                {{ activeUser.location.toUpperCase() }} - {{ activeUser.dept }} -
                                {{ activeUser.empno }} - {{ activeUser.name }}
                            </span>
                        </div>
                    </v-col>
                </v-row>

                <v-snackbar v-model="snackBar" right bottom color="deep-purple accent-4" elevation="24">
                    {{ snackBarText }}
                </v-snackbar>
            </v-container>
        </v-card>

        <v-btn x-large :disabled="isReviewButtonDisabled(postData) || loading" @click="approve()" color="success"
            elevation="2" raised style="position: fixed; bottom: 35px; right: 10px; z-index: 999;">
            <v-icon v-if="!loading">mdi-check-circle-outline</v-icon>
            <v-progress-circular v-else indeterminate color="red" size="50"
                style="position: absolute;"></v-progress-circular>
            <span v-if="!loading">{{ $t('Approve') }}</span>
        </v-btn>

        <v-btn x-large :disabled="isSendDataToSyno(postData) || loading" :loading="loading"
            @click="sendImgToSynologyChat" color="success" elevation="2" raised
            style="position: fixed; bottom: 35px; right: 200px; z-index: 999;">
            <span>{{ $t('Send To Synology') }}</span>
        </v-btn>

    </v-container>
</template>
<script>
import Masonry from 'masonry-layout';
import auth from '~/components/auth';
import VfaAppFlow from "../../../@global-component/vfa-updated2"; //vfa-app-flow
export default {
    layout: 'default',
    name: 'review',
    components: { VfaAppFlow, auth },
    data() {
        return {
            storageApi: 'http://gmo021.cansportsvg.com/api/storage/app/',
            msgApi: 'http://gmo021.cansportsvg.com/api/msg-center/sendOutMsg',
            api: 'http://gmo021.cansportsvg.com/api/camera-api/',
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
            listMailPs: [],
            filterType: 'all',
            loading: false,

            isPlaying: false,
            time_video: 0,
            progressVideo: 0,
            currentTime: 0,
            duration: 0,
            checkboxViewMode: true,
            listMsgChannelSyno: [],
        }
    },
    methods: {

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

        // 

        // Lấy style chia tỷ lệ cho ảnh và video
        getScaledStyle(url, index) {
            const item = this.renderPhoto[index];
            if (item.scaledWidth && item.scaledHeight) {
                return {
                    width: item.scaledWidth + 'px',
                    height: item.scaledHeight + 'px',
                    backgroundImage: `url(${url})`,
                    backgroundSize: 'cover',
                    backgroundPosition: 'center',
                };
            }
            return {};
        },

        isReviewButtonDisabled(postData) {
            if (postData) {
                // Kiểm tra quyền ở cấp độ Department Manager
                if (this.dataAppFlow && this.dataAppFlow[0] && Array.isArray(this.dataAppFlow[0].managers)) {
                    const managersDept = this.dataAppFlow[0].managers;

                    // Kiểm tra nếu user là manager hoặc là deputy có status = true
                    const isEmpInManagers = managersDept.some(manager =>
                        manager.empno === this.activeUser.empno ||
                        manager.deputies?.some(deputy => deputy.empno === this.activeUser.empno && deputy.status === true)
                    );

                    const isDeptValid = this.activeUser.dept === postData.dept ||
                        managersDept.some(manager => manager.dept.includes(postData.dept));

                    if (postData.status === 'waiting' && isEmpInManagers && isDeptValid) {
                        return false;
                    }
                }

                // Kiểm tra quyền ở cấp độ Product Security Supervisor
                if (this.dataAppFlow && this.dataAppFlow[1] && Array.isArray(this.dataAppFlow[1].managers)) {
                    const managersPs = this.dataAppFlow[1].managers;

                    // Kiểm tra nếu user là manager hoặc là deputy có status = true
                    const isEmpInPsManagers = managersPs.some(manager =>
                        manager.empno === this.activeUser.empno ||
                        manager.deputies?.some(deputy => deputy.empno === this.activeUser.empno && deputy.status === true)
                    );

                    if (postData.status === 'review' && isEmpInPsManagers) {
                        return false;
                    }
                }
            }

            return true;
        },

        empnoInMsgChannelSyno(empno, listMsgChannelSyno) {
  const emp = String(empno || '').trim();
  if (!emp || !Array.isArray(listMsgChannelSyno)) return false;

  return listMsgChannelSyno.some(item => {
    const msgId = String(item?.msg_id ?? '');

    // Khớp số empno đứng độc lập trong msg_id (tránh match lệch như 123 trong 1234)
    const inMsgId = new RegExp(`(^|\\D)${emp}(?=\\D|$)`).test(msgId);

    // Một số dữ liệu có thể là chuỗi JSON: '["41638","38146"]'
    let inTargets = false;
    const rawTargets = item?.targets_id;
    if (Array.isArray(rawTargets)) {
      inTargets = rawTargets.includes(emp);
    } else if (typeof rawTargets === 'string') {
      try {
        const parsed = JSON.parse(rawTargets);
        if (Array.isArray(parsed)) inTargets = parsed.includes(emp);
        else inTargets = rawTargets.includes(emp);
      } catch {
        inTargets = rawTargets.includes(emp);
      }
    }

    return inMsgId || inTargets;
  });
},

        isSendDataToSyno(postData) {
if (!postData) return true;

  // ✅ Điều kiện mới: empno phải tồn tại trong listMsgChannelSyno->msg_id (hoặc targets_id)
  const allowedByMsgList = empnoInMsgChannelSyno(postData.empno, this.listMsgChannelSyno);
  if (!allowedByMsgList) {
    // Không gửi nếu empno không nằm trong danh sách kênh
    return false;
  }

  // Giữ nguyên kiểm tra quyền ở cấp độ Product Security Supervisor
  if (this.dataAppFlow && this.dataAppFlow[1] && Array.isArray(this.dataAppFlow[1].managers)) {
    const managersPs = this.dataAppFlow[1].managers;

    // Kiểm tra nếu user là manager hoặc deputy (status = true)
    const isEmpInPsManagers = managersPs.some(manager =>
      manager.empno === this.activeUser.empno ||
      manager.deputies?.some(deputy => deputy.empno === this.activeUser.empno && deputy.status === true)
    );

    if (postData.status === 'approve' && isEmpInPsManagers) {
      return false;
    }
  }

  return true;
        },


        isEmpInLevel2Flow(empno, appFlowLevel) {
            if (!appFlowLevel || !appFlowLevel.managers) {
                return false;
            }

            for (let manager of appFlowLevel.managers) {
                if (manager.empno === empno) {
                    return true;
                }
            }
            return false;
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
                        deputies: x.deputies
                    };
                }),
            }));
            // this.listMailPs = this.dataAppFlow
            // .filter(item => item.level === "level2")
            // .flatMap(item => item.managers.map(manager => manager.email));
            this.listMailPs = this.dataAppFlow
                .filter(item => item.level === "level2")
                .flatMap(item =>
                    item.managers.flatMap(manager => [
                        manager.email,
                        ...manager.deputies
                            .filter(deputy => deputy.status === true)
                            .map(deputy => deputy.email)
                    ])
                );

        },
        async getMsgDataById(){
            await this.$axios.post('http://gmo021.cansportsvg.com/api/msg-center/getMsgIdData').then(res => {
                if (res.status === 200) {
                    console.log("res msg:", res.data);
                    // "msg_id": "CAMERA-APPROVED
                    this.listMsgChannelSyno = res.data.filter(x => x.msg_id.includes("CAMERA-APPROVED"));
                }
            }).catch(err => {
                this.showSnackBar(err, 3000); 
            })
        },
        async getDataById() {
            let params = {
                pid: this.postId,
                dept: this.activeUser.dept
            }
            await this.$axios.post(this.api + 'getDataById', params).then(res => {
                if (res.status === 200) {
                    this.postData = res.data;

                    if (res.data.status === 'waiting' || res.data.status === 'decline') {
                        let rawPhotos = JSON.parse(this.postData.photos_data);
                        rawPhotos.filter(x => {
                            x.newUrl = this.storageApi + x.url;
                            if (x.thumbnail) {
                                x.thumbUrl = this.storageApi + x.thumbnail;
                            }
                            x.selected = true;
                            x.deg = 0;
                        });
                        this.$set(this, 'photosData', rawPhotos);
                    } else {
                        this.$set(this, 'photosData', JSON.parse(this.postData.photos_data));
                    }
                    this.getMsgDataById();
                    this.snackBar = false;
                    this.loaded = true;
                }
            }).catch(err => {
                this.showSnackBar(err, 3000);
            })
        },

        sendImgToSynologyChat() {
            if (this.loading) return;
            this.loading = true; // khóa ngay

            const params = {
                eid: this.postData.eid,
                pid: this.postData.pid,
                xid: this.postData.xid,
                emp_id: this.postData.emp_id,
                process_type: this.postData.process_type,
                wm_mode: this.postData.wm_mode,
                ps_data: this.postData.ps_data,
                status: this.postData.status,
                ori_folder: this.postData.ori_folder,
                bcrypt_id: this.postData.bcrypt_id,
                valid_until: this.postData.valid_until,
                username: this.postData.username,
                name: this.postData.name,
                empno: this.postData.empno,
                dept: this.postData.dept,
                high_dept: this.postData.high_dept,
                email: this.postData.email,
            };

            // Gửi request kiểu "fire-and-forget" (không await, không xử lý phản hồi).
            this.$axios
                .post(this.api + 'sendImgToSynologyChat', params)
                .catch(() => { /* để PHP handle, không báo lỗi phía client */ });

            // Chỉ khóa 3s, sau đó mở khóa + hiện snackbar thành công
            setTimeout(() => {
                this.loading = false;
                this.showSnackBar('Send data to Synology Chat successfully', 3000);
            }, 3000);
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
        togglePreview_(index, url, deg) {
            this.$set(this.preview, 'index', index);
            this.preview.url = url;
            this.preview.deg = deg;
            this.overlay = true;
            this.animatePreview();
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
            // tắt phát video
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



        async approve() {
            if (this.checkedPhotoComp) {
                let c = confirm('Confirm approve all selected photos/videos ? \n Xác nhận chấp thuận tất cả ảnh/video đã chọn ? \n 确认批准所有选中的照片/视频吗？');
                if (c) {
                    this.loading = true;
                    if (this.postData && this.postData.status === 'waiting') {
                        let params = {
                            id: this.postData.pid,
                            dept_data: this.renderPhoto.filter(x => x.selected),
                            photos_data: this.renderPhoto,
                            status: 'review',
                            dept_logs: this.logComp,
                        }

                        let msgToPS = `Dear PS supervisor,<br>There's a batch of ${this.checkedPhotoComp} photo/video need your approval<br>Taken from : ${this.postData.dept} | ${this.postData.name} - ${this.postData.empno}<br>Please login to: http://gmo021.cansportsvg.com/camera/admin for further process.<br> Thanks`;

                        await this.$axios.post(this.api + 'reviewApproval', params).then(res => {
                            if (res.status === 200) {
                                //console.log(res.data);
                                this.sendMailToPS(msgToPS);
                                this.showSnackBar('Dept. approval has submitted. PS supervisor has received your request !', 2500);
                                setTimeout(() => {
                                    this.$router.push('./');
                                }, 2000);
                            }
                        }).catch(err => {
                            alert(err);
                        });
                    } else if (this.postData && this.postData.status === 'review') {
                        let params = {
                            id: this.postData.pid,
                            ps_data: this.renderPhoto,
                            photos: this.renderPhoto.filter(x => x.selected).map(x => x.newUrl),
                            status: 'approve',
                            ps_logs: this.logComp,
                            validHour: this.validHour,
                            mode: this.postData.process_type,
                            wm_mode: this.postData.wm_mode,
                        }
                        if (this.postData.process_type === 'pc') {
                            this.showSnackBar('Please be patient for high resolution photos processing !!!', 2500);
                        }
                        await this.$axios.post(this.api + 'adminApproval', params).then(async res => {
                            if (res.status === 200) {
                                if (res.data) {
                                    this.showSnackBar('Approved successfully. This page will refresh automatically, then you can setup the download time later.', 2500);
                                    let msg = `Dear ${this.postData.name},<br>Your photo/video(s) submitted on : ${this.postData.created_at} has been approved. <br>Approved status: ${this.checkedPhotoComp} / ${this.renderPhoto.length} <br>Please visit the link to perform the next steps: http://gmo021.cansportsvg.com/camera/admin/download?pid=${this.postData.pid} <br>Thanks & Regard `;
                                    // console.log("msg", msg);


                                    let msgDept = `Dear Manager,<br>Photo that your department submitted on : ${this.postData.created_at} has been approved. <br>Approved status: ${this.checkedPhotoComp} / ${this.renderPhoto.length}<br>Please visit the link to see the review or take the next steps: http://gmo021.cansportsvg.com/camera/admin/download?pid=${this.postData.pid} <br>Thanks & Best Regards`;

                                    let targetDept = `VG-EXPAT-${this.postData.dept}`;
                                    this.sendMailToSubmitter(this.postData.email, msg);
                                    // this.sendMailToDeptSubmitter (targetDept, msgDept, 'm');

                                    // Refetch latest data so status becomes 'approve'
                                    // and immediately enables "Send To Synology" without leaving the page.
                                    await this.getDataById();

                                    // setTimeout(() => { 
                                    //     this.$router.push('./');
                                    // }, 2000);
                                }
                            }
                        }).catch(err => {
                            alert(err);
                        });
                    }
                    this.loading = false;
                }
            }
            else {
                this.showSnackBar(`You haven't selected any photos for further approval.`);
            }
        },
        async declineThisForm() {
            let c = confirm('You are going to decline all photo/video of this batch ? \n Bạn sẽ từ chối tất cả ảnh/video của batch này ? \n 你将拒绝此批次的所有照片/视频吗？');
            if (c) {
                let reason = prompt('Decline reason:');
                if (reason) {
                    this.$set(this, 'declineReason', reason);
                    let params = {
                        id: this.postId,
                        level: 'dept',
                        logs: this.logComp,
                    }
                    await this.$axios.post(this.api + 'declineThisForm', params).then(res => {
                        if (res.status === 200 && res.data === 'declined') {
                            this.showSnackBar('This form has been declined. Re-direct to dashboard after 03 seconds.');
                            let d = this.postData;
                            let msg = `Dear ${d.name}<br>Your photo/video batch contain ${this.renderPhoto.length} photo/video(s) has been decline ( ID: ${this.postId} ).<br>Reason : ${this.declineReason}<br>By: ${this.activeUser.name} - ${this.activeUser.dept}<br>At: ${this.getFullDate()}<br>Please contact ${this.activeUser.name} for more information.`;
                            this.sendMailToSubmitter(this.postData.email, msg);
                            setTimeout(() => {
                                this.$router.push('./');
                            }, 3500);
                        }
                    }).catch(err => {
                        alert('ERR declineThisForm: ' + err);
                    })
                } else {
                    this.showSnackBar('Reason can not be empty!, Please try again', 3000);
                }
            }
        },
        showMap(pos) {
            let mUrl = `https://www.google.com/maps/search/?api=1&query=${pos.lat},${pos.long}`;
            window.open(mUrl);
        },
        async sendMailToPS(msg) {
            let data = {
                target: 'VG-CAM-ADMIN', // VG-CAM-ADMIN // this.listMailPs
                body: msg,
                msg_subject: 'VG photo review - Waiting PS approval',
                mail_template: "msgCenterMailTemplate",
                msg_type: 'm',
                msg_method: 'both',
                mail_data: JSON.stringify({
                    to: this.listMailPs, // "vg-lu.nguyen@spg-sportsgear.com", //this.listMailPs
                    cc: "vg-lu.nguyen@spg-sportsgear.com",
                    subject: "VG photo review - Waiting PS approval",
                    msgBody: msg,
                }),
            };
            await this.$axios.post(this.msgApi, data).then(res => {
                if (res.status === 200) {
                    // console.log(res.data);
                } else {
                    alert("error: " + res.status);
                }
            }).catch(err => {
                alert('MsgCenterErr: ' + err);
            })
        },

        async sendMailToSubmitter(email, msg) {
            let data = {
                token: null,
                target: email,
                body: msg,
                photoUrl: null,
                msg_subject: 'VG Photo review',
                msg_type: 's',
                msg_method: 'both',
            };
            await this.$axios.post(this.msgApi, data).then(res => {
                if (res.status === 200) {
                    // console.log(res.data);
                } else {
                    alert("error: " + res.status);
                }
            }).catch(err => {
                alert('MsgCenterErr: ' + err);
            })
        },
        async sendMailToDeptSubmitter(email, msg) {
            let data = {
                token: null,
                target: email,
                body: msg,
                photoUrl: null,
                msg_subject: 'VG Photo review - Approved',
                msg_type: 'm',
                msg_method: 'both',
            };
            await this.$axios.post(this.msgApi, data).then(res => {
                if (res.status === 200) {
                    // console.log(res.data);
                } else {
                    alert("error: " + res.status);
                }
            }).catch(err => {
                alert('MsgCenterErr: ' + err);
            })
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
                    // console.log(res.data);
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
        turnCheckedPhotos(dir) {
            let degs = [0, 90, 180, 270];
            this.photosData.filter(x => x.selected).forEach(x => {
                let _d = x.deg;
                let thisIndex = degs.indexOf(_d);
                if (dir === 'left') {
                    let _t = (thisIndex > 0) ? thisIndex -= 1 : 3;
                    _d = degs[_t];
                    thisIndex = _t;
                } else {
                    let _t = (thisIndex < 3) ? thisIndex += 1 : 0;
                    _d = degs[_t];
                    thisIndex = _t;
                }
                x.deg = _d;
            })
        }
    },
    computed: {
        canSendToSynology() {
            const postData = this.postData;
            if (!postData) return false;

            if (this.dataAppFlow && this.dataAppFlow[1] && Array.isArray(this.dataAppFlow[1].managers)) {
                const managersPs = this.dataAppFlow[1].managers;

                const isEmpInPsManagers = managersPs.some(manager =>
                    manager.empno === this.activeUser.empno ||
                    manager.deputies?.some(deputy => deputy.empno === this.activeUser.empno && deputy.status === true)
                );

                return postData.status === 'approve' && isEmpInPsManagers;
            }

            return false;
        },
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
        mediaLen() {
            let total = this.photosData.length;
            let photo = this.photosData.filter(item => item.type === 'photo').length;
            return {
                total,
                photo,
                video: total - photo,
            }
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
                name: this.activeUser.name,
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
    },
    mounted() {

        this.activeUser = this.$session.get('camera');
        if (this.$route.query.pid) {
            this.postId = this.$route.query.pid;
            this.getDataById();
            // this.getMsgDataById();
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
    },
    updated() {
        if (this.checkboxViewMode === 0) {
            this.$nextTick(() => {
                setTimeout(() => {
                    const elem = document.querySelector('.grid');
                    new Masonry(elem, {
                        itemSelector: '.grid-item',
                        percentPosition: true, // Cho phép tính toán layout dựa trên kích thước thực tế
                        gutter: 0 // Khoảng cách giữa các hình ảnh
                    });
                }, 500);
            });
        }
    }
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
    color: #ff0000;
    opacity: 0.8;
}

.map_icon:hover {
    left: 10px;
    bottom: 10px;
    transform: scale(1.5);
    color: #ff0000;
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
    height: 75vh;
    background-position: center;
    background-size: contain;
    background-repeat: no-repeat;
}

@media (max-width: 599px) {

    /* hoặc chiều rộng khác tùy thuộc vào yêu cầu của bạn */
    #customPreviewHolder {
        width: 80vw;
        height: 70vh;
        background-position: center;
        background-size: contain;
        background-repeat: no-repeat;
    }

    .row.rowOverlay {
        margin-bottom: 20px;
    }
}

@media (min-width: 600px) and (max-width: 960px) {
    .row.rowOverlay {
        margin-top: 25px;
        margin-bottom: 0px;
    }
}

#photoListingHolderOrg {
    width: 100%;
    height: 30vh;
    background-size: cover;
    background-position: initial;
    overflow: hidden;
    transition: 2s;
}

#photoListingHolderOrg.ngang:hover {
    transition: 2s;
    background-position: bottom;
}

#photoListingHolderOrg.doc:hover {
    transition: 2s;
    background-position: bottom;
}

.grid-item {
    margin-bottom: 20px;
    display: inline-block;
    box-sizing: border-box;
}

#photoListingHolder,
#videoListingHolder {
    width: 100%;
    height: auto;
    background-size: cover;
    background-position: center;
    overflow: hidden;
}

video {
    width: 100%;
    height: auto;
    object-fit: cover;
}

.grid-sizer,
.grid-item {
    width: 20%;
}

@media (max-width: 599px) {

    /* hoặc chiều rộng khác tùy thuộc vào yêu cầu của bạn */
    .grid-sizer,
    .grid-item {
        width: 50%;
    }

    #photoListingHolderOrg {
        width: 100%;
        height: 25vh;
        background-size: cover;
        background-position: initial;
        overflow: hidden;
        transition: 2s;
    }
}

@media (min-width: 600px) and (max-width: 959px) {

    /* sm trong Vuetify là từ 600px đến 959px */
    #photoListingHolderOrg {
        width: 100%;
        height: 40vh;
        background-size: cover;
        background-position: initial;
        overflow: hidden;
        transition: 2s;
    }
}

.previewMedia {
    width: 97%;
}

.custom-controls {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
}

.fixedHeader {
    position: fixed;
    top: 48px;
    left: 0;
    right: 0;
    z-index: 100;
    /* Đảm bảo phần tử nằm trên các phần tử khác */
    background-color: white;
    /* Đảm bảo nền không trong suốt */
    padding: 2px;
    /* Khoảng đệm cho phần tiêu đề */
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    /* Thêm bóng đổ để tách biệt */
}

.container.container--fluid {
    padding: 0px;
}
</style>
