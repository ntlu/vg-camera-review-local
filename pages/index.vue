<template>
<v-container class="fill-height" fluid>
    <auth></auth>
    <v-row justify="center" align="center" style="height: 100vh">
        <v-col align="right" cols="8" class="mx-auto d-flex justify-center align-center">
            <v-card elevation="2" outlined shaped tile class="pa-5" width="500">
                <v-card-title class="ma-0 pa-0 font-weight-light">
                    <v-icon>mdi-account</v-icon>
                    Login
                </v-card-title>
                <v-divider></v-divider>
                <v-text-field ref="usernameField" v-model="username" label="Username" type="text">
                </v-text-field>
                <v-text-field v-model="password" @keyup.enter="doLogin()" label="Password" type="password">
                </v-text-field>
                <v-row align="center" justify="space-between" class="px-3">
                    <v-fade-transition>
                        <v-checkbox v-show="username && password" v-model="rememberMe" label="Remember me"></v-checkbox>
                    </v-fade-transition>
                    <v-fade-transition>
                        <v-btn @click="doLogin()" v-show="username && password" color="warning">Login</v-btn>
                    </v-fade-transition>
                </v-row>
            </v-card>
        </v-col>
    </v-row>
    <v-snackbar v-model="snackBar" right bottom color="deep-purple accent-4" elevation="24">
        {{ snackBarText }}
    </v-snackbar>
</v-container>
</template>

<script>
import auth from '~/components/auth';
export default {
    layout: 'blank',
    component: ['auth'],
    data() {
        return {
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
            await this.$axios.post(this.userApi + 'login', params).then(res => {
                console.log(res.status);
                if (res.status === 200) {
                    if (res.data === 'wrong') {
                        this.showSnackBar(`Wrong username / password !\nPlease try again...`, 2000);
                    } else {
                        let app_roles = JSON.parse(res.data.app_roles);
                        res.data.app_roles = app_roles.find(x => x.app === 'camera');
                        // this.$store.commit('UPDATE_USER', res.data);
                        this.$session.set('camera-auth', res.data);
                        if (this.rememberMe) {
                            this.$session.set('camera-remember', {
                                u: this.username,
                                p: this.password
                            });
                        }
                        if (app_roles.find(x => x.app === 'camera').role !== 'user') {
                            this.$router.push('./dashboard');
                        } else {
                            this.$router.push('./upload-photo');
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

        this.$refs.usernameField.focus();
        if (this.$session.get('camera-auth')) {
            // this.$router.push('./dashboard');
        }
        if (this.$session.get('camera-remember')) {
            let r = this.$session.get('camera-remember');
            this.username = r.u;
            this.password = r.p;
            this.rememberMe = true;
        }

         if (this.$route.query.portal_login !== undefined && this.$session.has('vg-portal')) {
            let ss = this.$session.get('vg-portal');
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
