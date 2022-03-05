<template>
<v-container fluid>
    <auth></auth>
    <v-card v-if="postData && postData.status === 'approve'" outlined class="mx-auto mb-5">
        <v-card-title>
            <v-icon>mdi-download-lock-outline</v-icon>
            Download setting
        </v-card-title>
        <v-divider></v-divider>
        <v-container fluid>
            <v-row>
                <v-col lg="3">
                    <v-text-field disabled hide-details="" outlined prepend-icon="mdi-folder-open-outline" readonly v-model="postData.ori_folder" label="Origin folder" dense persistent-hint hint="Read only" class="mb-3"></v-text-field>
                </v-col>
                <v-col lg="3">
                    <v-text-field disabled hide-details="" outlined prepend-icon="mdi-asterisk" readonly v-model="postData.bcrypt_id" label="Encrypted ID" dense hint="Read only" persistent-hint></v-text-field>
                </v-col>
                <v-col lg="3">
                    <v-text-field hide-details="" color="orange" class="mb-3" outlined prepend-icon="mdi-clock-end" type="number" v-model="validHour" label="Expired in (hrs)" dense></v-text-field>
                </v-col>
                <v-col lg="3">
                    <v-text-field hide-details="" disabled outlined prepend-icon="mdi-calendar" readonly v-model="postData.valid_until" label="Valid ultil (Y-m-d hh:mm:ss)" dense></v-text-field>
                </v-col>
                <v-col lg="3">
                    <v-btn @click="updateValidTime()" color="error" class="mb-3">
                        <v-icon>mdi-lock-reset</v-icon>
                        Update time
                    </v-btn>
                </v-col>
                <v-col lg="2">
                    <v-btn @click="testDownload()" color="success">
                        <v-icon>mdi-download-outline</v-icon>
                        Test download
                    </v-btn>
                </v-col>
            </v-row>
        </v-container>
    </v-card>
    <v-card outlined class="mx-auto">
        <v-card-title class="d-flex justify-space-between">
            <div>
                <v-btn color="error" outlined small to="/dashboard">
                    <v-icon>mdi-arrow-left-bold</v-icon> Back
                </v-btn>
                <v-icon>mdi-account-eye-outline</v-icon>
                <small>Selected: {{ checkedPhotoComp }} / {{ renderPhoto.length}}</small> | <v-chip x-small color="orange" dark>{{ $session.get('camera-auth').app_roles.role }} level</v-chip> <br>
            </div>
            <div>
                <v-btn color="warning" outlined small @click="turnCheckedPhotos('left')">
                    <v-icon>mdi-checkbox-multiple-marked-outline</v-icon> Rotate left
                </v-btn>
                <v-btn color="warning" outlined small @click="turnCheckedPhotos('right')">
                    <v-icon>mdi-checkbox-multiple-marked-outline</v-icon> Rotate right
                </v-btn>
                <v-btn color="primary" small @click="checkAll()">
                    <v-icon>mdi-checkbox-multiple-marked-outline</v-icon> Check All
                </v-btn>
                <v-btn color="primary" small @click="unCheckAll()">
                    <v-icon>mdi-checkbox-multiple-blank-outline</v-icon> Un Check All
                </v-btn>
                <v-btn color="error" small @click="declineThisForm()">
                    <v-icon>mdi-file-cancel-outline</v-icon> Decline
                </v-btn>
            </div>
        </v-card-title>
        <v-divider></v-divider>
        <v-container fluid>
            <v-overlay :value="overlay" opacity="0.8" color="white">
                <v-row>
                    <v-col class="align-center text-center">
                        <div @click="closeOverlay()" id="customPreviewHolder" :style="`background-image: url(${previewPhotoComp});transform: rotate(${(renderPhoto.length)?renderPhoto[preview.index].deg:0}deg);`"></div>
                        <v-btn color="primary" fab v-show="nav.prev" icon @click="previewNav('prev')">
                            <v-icon>mdi-arrow-left-thick</v-icon>
                        </v-btn>
                        <v-btn color="primary" fab icon @click="rotatePhoto('left')">
                            <v-icon>mdi-rotate-left</v-icon>
                        </v-btn>
                        <v-btn color="primary" fab icon @click="rotatePhoto('right')">
                            <v-icon>mdi-rotate-right</v-icon>
                        </v-btn>
                        <v-btn color="primary" fab v-show="nav.next" icon @click="previewNav('next')">
                            <v-icon>mdi-arrow-right-thick</v-icon>
                        </v-btn>
                    </v-col>
                </v-row>
            </v-overlay>
            <v-row>
                <v-col v-for="(i,index) in 6" v-if="!loaded" :key="index">
                    <v-skeleton-loader class="mx-auto" max-width="300" type="card"></v-skeleton-loader>
                </v-col>
                <v-col lg="3" v-for="(img,index) in renderPhoto" :key="index">
                    <div style="position: relative;">
                        <div v-if="postData.process_type==='phone'" id="photoListingHolder" :class="(img.deg === 90 || img.deg === 270)?'ngang':'doc'" :style="`transform: rotate(${img.deg}deg); background-image: url(${img.newUrl});`" @click="togglePreview(index,img.newUrl,img.deg)"></div>
                        <div v-else id="photoListingHolder" :class="(img.deg === 90 || img.deg === 270)?'ngang':'doc'" :style="`transform: rotate(${img.deg}deg); background-image: url(${img.thumbUrl});`" @click="togglePreview(index,img.thumbUrl,img.deg)"></div>
                        <v-icon class="map_icon" @click="showMap(img.pos)" dark>mdi-map-marker-alert</v-icon>
                        <input class="item_checkbox" type="checkbox" v-model="img.selected" @change="toggleSelect(index,$event)">
                    </div>
                </v-col>
            </v-row>

            <v-snackbar v-model="snackBar" right bottom color="deep-purple accent-4" elevation="24">
                {{ snackBarText }}
            </v-snackbar>
        </v-container>
    </v-card>
    <v-btn @click="approve()" color="success" elevation="2" fab raised style="position: fixed; bottom: 15px; right : 15px; z-index: 999;">
        <v-icon>mdi-check-circle-outline</v-icon>
    </v-btn>
</v-container>
</template>

<script>
import auth from '~/components/auth';
export default {
    component: ['auth'],
    data() {
        return {
            storageApi: 'http://gmo021.cansportsvg.com/api/storage/app/camera-storage/',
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
            validHour: 24,
            preview: {
                index: 0,
                url: null,
                deg: 0,
            },
            overlay: false,
            nav: {
                next: true,
                prev: false,
            },
            deptSupervisorEmail: [],
        }
    },
    methods: {
        async getDataById() {
            let params = {
                pid: this.postId,
                dept: this.activeUser.dept
            }
            await this.$axios.post(this.api + 'getDataById', params).then(res => {
                if (res.status === 200) {
                    this.postData = res.data;
                    if (this.postData.status === 'approve') {
                        this.$set(this, 'photosData', JSON.parse(this.postData.ps_data));
                    } else {
                        this.$set(this, 'photosData', JSON.parse(this.postData.dept_data));
                    }
                    this.expatByHighDept();
                    this.snackBar = false;
                    this.loaded = true;
                }
            }).catch(err => {
                this.showSnackBar(err, 3000);
            })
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
        togglePreview(index, url) {
            this.$set(this.preview, 'index', index);
            this.preview.url = url;
            this.overlay = true;
            this.animatePreview();
        },
        rotatePhoto(direction) {
            let degs = [0, 90, 180, 270];
            let _d = this.renderPhoto[this.preview.index].deg;
            let thisIndex = degs.indexOf(_d);

            if (direction === 'left') {
                let _t = (thisIndex > 0) ? thisIndex -= 1 : 3;
                _d = degs[_t];
                thisIndex = _t;
            } else {
                let _t = (thisIndex < 3) ? thisIndex += 1 : 0;
                _d = degs[_t];
                thisIndex = _t;
            }
            this.$set(this.renderPhoto[this.preview.index], 'deg', _d);
        },
        animatePreview() {
            this.imgTransition = false;
            setTimeout(() => {
                this.imgTransition = true;
            }, 200);
        },
        closeOverlay() {
            this.overlay = false;
        },
        previewNav(action) {
            if (action === 'prev') {
                this.preview.index -= 1;
            } else {
                this.preview.index += 1;
            }
            this.animatePreview()
        },
        async approve() {
            if (this.checkedPhotoComp) {
                let c = confirm('You are going to approve all selected photos ?');
                if (c) {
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
                        this.showSnackBar('Please be patient for high resolution photos processing !!!', 5000);
                    }
                    await this.$axios.post(this.api + 'adminApproval', params).then(res => {
                        if (res.status === 200) {
                            if (res.data) {
                                this.showSnackBar('Approved successfully. This page will refresh automatically, then you can setup the download time later.', 5000);
                                let msg = `Dear ${this.postData.name},<br>Your photo taken on : ${this.postData.created_at} has been approved. <br>Approved status: ${this.checkedPhotoComp} / ${this.renderPhoto.length} <br>Download link : ${this.api}download/${res.data.bcrypt_id} <br>Valid until: ${res.data.valid_until} <br>Please pay attention and download on time. <br>Thanks & Regard `;
                                // Notify to person who took those photo and their supervisors only
                                this.notifySingle(this.postData.email, msg);
                                this.deptSupervisorEmail.forEach(x => {
                                    this.notifySingle(x, msg);
                                })
                                // this.notifyDept(msg);
                                setTimeout(() => {
                                    location.reload();
                                }, 5000);
                            }
                        }
                    }).catch(err => {
                        alert(err);
                    });
                }
            } else {
                this.showSnackBar(`You haven't selected any photos for further approval.`);
            }
        },
        async declineThisForm() {
            let c = confirm('You are going to decline all photo of this batch ?');
            if (c) {
                let reason = prompt('Decline reason:');
                if (reason) {
                    this.$set(this, 'declineReason', reason);
                    let params = {
                        id: this.postId,
                        level: 'ps',
                        logs: this.logComp,
                    }
                    await this.$axios.post(this.api + 'declineThisForm', params).then(res => {
                        if (res.status === 200 && res.data === 'declined') {
                            this.showSnackBar('This form has been declined. Re-direct to dashboard after 03 seconds.');
                            let d = this.postData;
                            let msg = `Dear ${d.name}<br>Your photos batch contain ${this.renderPhoto.length} photo(s) has been decline.<br>Reason : ${this.declineReason}<br>By: ${this.activeUser.name} - ${this.activeUser.dept}<br>At: ${this.getFullDate()}<br>Please contact ${this.activeUser.name} for more information.`;
                            this.notifySingle(this.postData.email, msg);
                            setTimeout(() => {
                                this.$router.push('./dashboard');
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
        async notifyAdmin(msg) {
            let data = {
                token: null,
                target: 'VG-CAM-PS',
                body: msg,
                photoUrl: null,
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
        async notifySingle(email, msg) {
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
                    console.log(res.data);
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
                    console.log(res.data);
                } else {
                    alert("error: " + res.status);
                }
            }).catch(err => {
                alert('MsgCenterErr: ' + err);
            })
        },
        checkAdminRole() {
            if (this.activeUser.app_roles.role !== 'admin') {
                this.$router.push('./dashboard');
                console.log('wrong role');
            }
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
        async updateValidTime() {
            let params = {
                validHour: this.validHour,
                id: this.postData.pid,
            };
            await this.$axios.post(this.api + 'updateValidTime', params).then(res => {
                if (res.status === 200) {
                    this.$set(this.postData, 'valid_until', res.data);
                }
            }).catch(err => {
                alert(err);
            })
        },
        async expatByHighDept() {
            await this.$axios.post(this.api + 'expatByHighDept', {
                high_dept: this.postData.high_dept,
                app_roles: 'camera'
            }).then(res => {
                console.log(res.data);
                if (res.status === 200) {
                    this.deptSupervisorEmail = res.data.map(x => x.email);
                }
            }).catch(err => {
                alert(err);
            })
        },
        testDownload() {
            window.open(this.api + 'download/' + this.postData.bcrypt_id);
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
        renderPhoto() {
            let r = this.photosData;
            if (r.length) {
                return r;
            } else {
                return [];
            }
        },
        previewPhotoComp() {
            if (this.renderPhoto.length) {
                 if (this.postData.process_type === 'pc') {
                    return this.renderPhoto[this.preview.index].thumbUrl;
                } else {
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
                when: this.getFullDate()
            }
        }
    },
    watch: {
        'preview.index': function (n, o) {
            this.nav.prev = (n === 0) ? false : true;
            this.nav.next = (n === (this.renderPhoto.length - 1)) ? false : true;
        }
    },
    mounted() {
        this.activeUser = this.$session.get('camera-auth');
        this.$nextTick(() => {
            this.checkAdminRole();
        })
        if (this.$route.query.pid) {
            this.postId = this.$route.query.pid;
            this.getDataById();
            this.showSnackBar('Please wait for photo loading....', 1000);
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
    height: 95vh;
    background-position: center;
    background-size: contain;
    background-repeat: no-repeat;
}

#photoListingHolder {
    width: 100%;
    height: 45vh;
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
</style>
