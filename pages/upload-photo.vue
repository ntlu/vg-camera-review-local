<template>
<v-container>
    <auth></auth>
    <v-card outlined class="mx-auto">
        <v-card-title class="text-uppercase font-weight-light">
            <v-icon>mdi-cloud-upload-outline</v-icon>
            Watermark processing
        </v-card-title>
        <v-divider></v-divider>
        <v-container>
            <v-row>
                <v-col lg="12">
                    <v-row>
                        <v-col lg="6">
                            <p><b>Footnote information: </b> <code>{{footNoteComp}}</code> </p>
                        </v-col>
                        <v-col lg="6">
                            <v-radio-group v-model="wmType" hide-details="" row style="position: relative; bottom : 18px">
                                <v-radio color="primary" label="VG watermark" value="normal"></v-radio>
                                <v-radio color="warning" label="Planning" value="pl"></v-radio>
                                <v-radio color="error" label="No watermark" value="nomw"></v-radio>
                            </v-radio-group>
                        </v-col>
                    </v-row>
                    <div id="dropZone" @dragover.prevent @drop.stop.prevent="dropHandler" class="text-center">
                        <v-row align="center" class="">
                            <v-col lg="6" style="border-right: 3px dashed #ccc; position: relative;">
                                <v-icon size="120px">mdi-cloud-upload-outline</v-icon>
                                <p>Drag and drop photo here !!!
                                    <span class="green--text" v-show="files.length">{{files.length}} photo(s) selected</span>
                                </p>
                                <h3 style="position: absolute;right: -32px;top: 34%;background: white;border: 3px dashed rgb(204, 204, 204);padding: 0.8em;border-radius: 50%;">OR</h3>
                            </v-col>
                            <v-col lg="6">
                                <v-file-input v-model="files" multiple style="width: 450px" class="mx-auto" dense persistent-hint hint="Only allow JPEG file format. Maximum 100 photos a time." label="File input" outlined prepend-icon="mdi-camera"></v-file-input>
                            </v-col>
                        </v-row>
                    </div>
                </v-col>

                <v-col class="text-right" lg="12">
                    <v-btn @click.one="doUpload" color="success">
                        <v-icon left>mdi-cloud-upload-outline</v-icon>
                        Upload
                    </v-btn>
                </v-col>
            </v-row>
            <v-snackbar v-model="snackBar" right bottom color="deep-purple accent-4" elevation="24">
                {{ snackBarText }}
            </v-snackbar>
        </v-container>
    </v-card>
</v-container>
</template>

<script>
import auth from '~/components/auth';
import dayjs from 'dayjs';
export default {
    component: ['auth'],
    mixins: [auth],
    data() {
        return {
            api: 'http://gmo021.cansportsvg.com/api/camera-api/',
            snackBar: false,
            snackBarText: null,
            activeUser: {},
            wmType: 'normal',
            files: {},
        }
    },
    methods: {

        showSnackBar(msg, timeout) {
            this.snackBar = true;
            this.snackBarText = msg;
            setTimeout(() => {
                this.snackBar = false;
                this.snackBarText = null;
            }, timeout);
        },
        dropHandler(evt) {
            let _files = evt.dataTransfer.files;
            if (_files.length > 100) {
                this.showSnackBar('Over 100 photos selected. Please try again!', 3000);
            } else {
                this.files = _files;
            }
        },
        async doUpload() {
            let _fmtTime = dayjs().format('-DDMMYY-HHms');
            if (this.files.length) {
                let formData = new FormData();
                this.files.forEach(x => {
                    formData.append('files[]', x);
                })
                formData.append('folder', this.activeUser.empno + _fmtTime);
                formData.append('empid', this.activeUser.id);
                formData.append('dept', this.activeUser.dept);
                formData.append('footNote', this.footNoteComp);
                formData.append('wm_mode', this.wmType);
                let options = {
                    method: 'post',
                    url: this.api + 'cameraUpload',
                    data: formData,
                    maxContentLength: 9000000000,
                    maxBodyLength: 90000000000
                };
                await this.$axios(options).then(res => {
                    if (res.status === 200) {
                        this.showSnackBar('Uploaded successfully. Pleas wait for ' + this.activeUser.dept + ' manager approval.', 8000);
                        this.files = {};
                    }
                }).catch(err => {
                    this.showSnackBar('doUpload: ' + err);
                });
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
    },
    computed: {
        footNoteComp() {
            if (this.$session.has('camera')) {
                let _e = this.$session.get('camera');
                return `${_e.empno}|${_e.name}|${_e.dept}|${this.getFullDate()}`;
            }
        },
    },
    mounted() {
        if (this.$session.has('camera')) {
            this.activeUser = this.$session.get('camera');
        }
    }
}
</script>

<style>
#dropZone {
    border: 3px dashed #ccc;
    overflow: hidden;
}
</style>
