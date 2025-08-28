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
                    <v-btn dark @click="doLogin()" color="orange" :loading="isLoading">
                        <v-icon left> mdi-login-variant</v-icon>
                        {{$t('login')}}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-col>
        
        <v-snackbar v-model="snackBar" right bottom color="deep-purple accent-4" elevation="24">
            {{ snackBarText }}
        </v-snackbar>
        <AuthComp ref="authComp" app="camera" @setUser="setUser" />
    </v-container>
    
</template>

<script>
import AuthComp from "../../../@global-component/auth-comp";
export default {
    name: 'LoginPage',
    layout: 'blank', 
    components: {
        AuthComp,
    },
    data() {
        return {
            lang: 'en',
            username: '',
            password: '',
            rememberMe: false,
            snackBar: false,
            snackBarText: null,
            api: this.$config.api || 'http://gmo021.cansportsvg.com/api/camera-api/',
            userApi: this.$config.userApi || 'http://gmo021.cansportsvg.com/api/global-user/',
            isLoading: false
        }
    },
    methods: {
        setUser(user) {
            const appRoles = JSON.parse(user.app_roles);
            const cameraRole = appRoles.find(x => x.app === 'camera');
            
            if (!cameraRole) {
                this.showSnackBar(this.$t('No access to camera system'), 2000);
                return;
            }
            
            // Set session data
            this.$session.set('camera', {
                ...user,
                app_roles: cameraRole
            });
            
            // Handle remember me
            if (this.rememberMe) {
                this.$session.set('camera-remember', {
                    u: this.username,
                    p: this.password
                });
            }if (this.$route.query.pid) 
            {
                this.$router.push('./download?pid=' + this.$route.query.pid);
            } else {
                this.$router.push('./dashboard');
            }
        },
        async doLogin() {
            if (!this.username || !this.password) {
                this.showSnackBar(this.$t('failed_msg'), 2000);
                return;
            }
            
            this.isLoading = true;
            try {
                const response = await this.$axios.post(this.userApi + 'login', {username: this.username,password: this.password
                });if (response.status === 200) {
                    if (response.data === 'wrong') {
                        this.showSnackBar(this.$t('failed_msg'), 2000);
                    } else {this.$refs.authComp.handleAuthResponse(response.data);
                    }
                }
            } catch (err) {
                this.showSnackBar(err.toString(), 3500);
            } finally {
                this.isLoading = false;
            }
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
        
        try {
            if (this.$route.query.session) {
                // Decode the URL-safe base64 string
                const base64String = decodeURIComponent(this.$route.query.session);
                let decodedString;
                
                try {
                    // Convert base64 to string
                    decodedString = atob(base64String);
                    const sessionObject = JSON.parse(decodedString);
                    if (sessionObject && sessionObject.username && sessionObject.password) {
                        this.username = sessionObject.username;
                        this.password = sessionObject.password;
                        this.$nextTick(() => {
                            this.doLogin();
                        });
                    }
                } catch (decodeError) {
                    console.error("Error decoding base64 or parsing JSON:", decodeError);
                }
            }
        } catch (error) {
            console.error("Error processing session:", error);
        }

        // Handle remembered credentials
        if (this.$session.get('camera-remember')) {
            const remembered = this.$session.get('camera-remember');
            this.username = remembered.u;
            this.password = remembered.p;
            this.rememberMe = true;
        }

        // Handle portal login
        if (this.$route.query.portal_login !== undefined && this.$session.has("vg-portal")) {
            const portalSession = this.$session.get("vg-portal");
            if (portalSession.has_acc) {
                this.username = portalSession.username;
                this.password = portalSession.password;
                this.$nextTick(() => {
                    this.doLogin();
                });
            }
        }

        // Redirect if already logged in
        if (this.$session.has('camera')) {
            this.$router.push('./dashboard');
        }
    }
}
</script>
