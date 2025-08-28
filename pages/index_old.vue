<i18n>
    {
        "en": {
            "title": "Login: Camera Image management",
            "username": "User",
            "password": "Password",
            "failed_msg": "Wrong username or password!",
            "Forgot Password": "Forgot Password",
            "Register account": "Register account",
            "login": "Login"
        },
        "cn": {
            "Forgot Password":"忘記密碼",
            "Register account":"註冊帳戶",
            "title": "登入系統：相機-影像管理",
            "username": "使用者",
            "password": "密碼",
            "failed_msg": "错误的用户名或密码",
            "If you forgot your password ":"如果您忘記密碼",
            "click here":"點這裡",
            "login": "登入" 
        },
        "vi": {
            "Forgot Password":"Quân mật khẩu",
            "Register account":"Đăng ký tài khoản",
            "click here":"Bấm vào đây",
            "failed_msg": "Sai tên đăng nhập hoặc mật khẩu!",
            "If you forgot your password ":"Nếu bạn quên mật khẩu ",
            "title": "Hệ thống Quản lý Ảnh ( Camera )",
            "username": "Tài khoản",
            "password": "Mật khẩu",
            "login": "Đăng nhập"
        }
    }
</i18n>

<template>
    <v-container class="fill-height pa-2" fluid>
        <auth></auth>
        <v-col sm="12" md="12" cols="12" style="padding: 0px;">
            <v-card class="mx-auto" max-width="450">
                <v-toolbar color="orange" dark flat>
                    <v-toolbar-title class="text-center">
                        {{$t('title')}}
                    </v-toolbar-title>
                </v-toolbar>
                <v-card-text>
                    <v-text-field hide-details="" class="pb-2" v-model="username" :label="$t('username')" outlined></v-text-field>
                    <v-text-field hide-details="" class="pb-2" @keypress.enter="doLogin()" v-model="password" :label="$t('password')" type="password" outlined></v-text-field>
                    <div style="display: flex; justify-content: space-between;">
                        <a href="http://gmo021.cansportsvg.com/s/reset-pw" target="_blank">{{ $t('Forgot Password') }}</a>
                        <a href="http://gmo021.cansportsvg.com/s/create-account" target="_blank">{{ $t('Register account') }}</a>
                    </div>
                    <v-radio-group hide-details="" row v-model="lang">
                        <v-radio @click.prevent.stop="$i18n.setLocale('en')" label="English" value="en"></v-radio>
                        <v-radio @click.prevent.stop="$i18n.setLocale('vi')" label="Tiếng Việt" value="vi"></v-radio>
                        <v-radio @click.prevent.stop="$i18n.setLocale('cn')" label="中文" value="cn"></v-radio>
                    </v-radio-group>
                </v-card-text>
                <v-card-actions class="justify-end">
                    <v-btn dark @click="doLogin()" color="orange">
                        <v-icon left> mdi-login-variant</v-icon>
                        {{$t('login')}}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-col>
        
        <v-snackbar v-model="snackBar" right bottom color="deep-purple accent-4" elevation="24">
            {{ snackBarText }}
        </v-snackbar>
    </v-container>
</template>

<script>
    import auth from '~/components/auth';
    export default {
        name: 'LoginPage',
        layout: 'blank', 
        component: ['auth'], 
        data() {
            return {
                lang: 'en',
                username: '',
                password: '',
                rememberMe: false,
                snackBar: false,
                snackBarText: null,
                api: 'http://gmo021.cansportsvg.com/api/camera-api/',
                userApi: 'http://gmo021.cansportsvg.com/api/global-user/',
            }
        },
        methods: {
            async doLogin() {
                let params = {
                    username: this.username,
                    password: this.password,
                }
                if (window.location.protocol === 'https:') {
                    this.userApi = 'https://gmo021.cansportsvg.com/api/global-user/';
                } else {
                    this.userApi = 'http://gmo021.cansportsvg.com/api/global-user/';
                }
                
                await this.$axios.post(this.userApi + 'login', params).then(res => {
                    console.log(res.status);
                    if (res.status === 200) {
                        if (res.data === 'wrong') {
                            this.showSnackBar(`Wrong username / password !\nPlease try again...`, 2000);
                        } else {
                            let app_roles = JSON.parse(res.data.app_roles);
                            res.data.app_roles = app_roles.find(x => x.app === 'camera');
                            // this.$store.commit('UPDATE_USER', res.data);
                            this.$session.set('camera', res.data);
                            if (this.rememberMe) {
                                this.$session.set('camera-remember', {
                                    u: this.username,
                                    p: this.password
                                });
                            }
                            // if (app_roles.find(x => x.app === 'camera').role !== 'user') {
                            //     this.$router.push('./dashboard');
                            // } else {
                            //     this.$router.push('./upload-photo'); 
                            // }
                            if (this.$route.query.pid) {
                                // Điều hướng tới trang download với pid
                                this.$router.push('./download?pid=' + this.$route.query.pid);
                            } 
                            // else if (app_roles.find(x => x.app === 'camera').role !== 'user') {
                            //     // Nếu role  != 'user'
                            //     this.$router.push('./dashboard');
                            // } 
                            else {
                                this.$router.push('./dashboard');
                            }
                        }
                    } else {
                        // alert('Wrong username / password !\nPlease try again...');
                        this.showSnackBar(`Wrong username / password !\nPlease try again... else`, 2000);
                        
                    }
                }).catch(err => {
                    this.showSnackBar(`${err}`, 3500);
                })
            },
            showSnackBar(msg, timeout) {
                this.snackBar = true;
                this.snackBarText = msg;
                setTimeout(() => {
                    this.snackBar = false;
                    this.snackBarText = null;
                }, timeout);
            },
            checkRemember() {
                
            },
        },
        watch: {
            rememberMe: function (n, o) {
                if (n && this.username && this.password) {
                    this.$session.set('camera-remember', {
                        u: this.username,
                        p: this.password
                    });
                } else {
                    this.$session.remove('camera-remember');
                    this.showSnackBar('Turn off', 2000);
                }
            }
        },
        mounted() {
            
            // this.$refs.usernameField.focus();
            // if (this.$session.get('camera')) {
            //     this.$router.push('./dashboard');
            // }
            
            try {
                const decodedSession = atob(this.$route.query.session);
                const sessionObject = JSON.parse(decodedSession);
                console.log("Decoded Session:", sessionObject);
                
                // Attempt login with decoded credentials
                if (sessionObject.username && sessionObject.password) {
                    this.username = sessionObject.username;
                    this.password = sessionObject.password;
                    setTimeout(() => {
                        this.doLogin();
                    }, 500);
                }
            } catch (error) {
                console.error("Error decoding session:", error);
            }
            if (this.$session.get('camera-remember')) {
                let r = this.$session.get('camera-remember');
                this.username = r.u;
                this.password = r.p;
                this.rememberMe = true;
            }
            
            if (
            this.$route.query.portal_login !== undefined &&
            this.$session.has("vg-portal")
            ) {
                let ss = this.$session.get("vg-portal");
                if (ss.has_acc == true) {
                    this.username = ss.username;
                    this.password = ss.password;
                    setTimeout(() => {
                        this.doLogin();
                    }, 500);
                }
            }
        }
    }
</script>
