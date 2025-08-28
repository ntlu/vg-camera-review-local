<template>
 <div>   
    <v-app v-if="loaded" dark>
        <v-navigation-drawer style="z-index: 1000;" color="#ff9800e0" dark v-model="drawer" :mini-variant="miniVariant" temporary :clipped="clipped" fixed app>
            <v-list>
                <v-list-item v-for="(item, i) in renderMenu" :key="i" :to="item.to" router exact>
                    <v-list-item-action>
                        <v-icon>{{ item.icon }}</v-icon>
                    </v-list-item-action>
                    <v-list-item-content>
                        <v-list-item-title v-text="item.title" />
                    </v-list-item-content>
                </v-list-item>
                <v-list-item @click="doLogout()">
                    <v-list-item-action>
                        <v-icon>
                            mdi-logout-variant
                        </v-icon>
                    </v-list-item-action>
                    <v-list-item-content>
                        <v-list-item-title v-text="`Logout`" />
                    </v-list-item-content>
                </v-list-item>
            </v-list>
        </v-navigation-drawer>
        <v-app-bar color="orange" dark dense :clipped-left="clipped" fixed app>
            <v-app-bar-nav-icon v-if="$vuetify.breakpoint.smAndUp" @click.stop="drawer = !drawer" />
            <v-toolbar-title v-if="$vuetify.breakpoint.mdAndUp" style="color: white; font-weight: 500" v-text="$t('appname')" />
            
            <div v-if="$vuetify.breakpoint.xsOnly">
                <v-select
                :items="itemsLocale" 
                v-model="selectedLocale"
                @change="locale(selectedLocale)"
                hide-details
                outlined
                dense
                style="font-size: 12px; max-width: 110px; z-index: 10000; "
                prepend-inner-icon="mdi-earth" 
                >
            </v-select>
        </div>
        <v-spacer />
        
        <div v-if="$vuetify.breakpoint.smAndUp">
            <v-btn @click="locale('vi')" text>VI</v-btn>
            <v-btn @click="locale('en')" text>EN</v-btn>
            <v-btn @click="locale('cn')" text class="mr-10">中文</v-btn>
        </div>
        
        <label v-if="$session.has('camera')">
            {{ $t("hi") }}: {{ $session.get("camera").name }} - 
            {{ $session.get("camera").dept }}
        </label>
        
        <v-btn :style="$vuetify.breakpoint.smAndUp ? 'margin-left: 12px;' : 'width: 35px; height: 35px;'" @click="doLogout()" :outlined="$vuetify.breakpoint.smAndUp" :icon="$vuetify.breakpoint.xsOnly" dark>
            <template v-if="$vuetify.breakpoint.xsOnly">
                <v-icon color="red">mdi-logout-variant</v-icon>
            </template>
            <template v-else>
                {{ $t("logout") }}
                <v-icon right>mdi-logout-variant</v-icon>
            </template>
        </v-btn>
    </v-app-bar>
    <v-main>
        <v-container fluid>
            <nuxt />
        </v-container>
    </v-main>
    <v-navigation-drawer v-model="rightDrawer" :right="right" temporary fixed>
        <v-list>
            <v-list-item @click.native="right = !right">
                <v-list-item-action>
                    <v-icon light>
                        mdi-repeat
                    </v-icon>
                </v-list-item-action>
                <v-list-item-title>Switch drawer (click me)</v-list-item-title>
            </v-list-item>
        </v-list>
    </v-navigation-drawer>
    <v-footer :absolute="!fixed" class="text-right" app>
        <small>&copy; {{ new Date().getFullYear() }} Developed by VG - PS team</small>
    </v-footer>
</v-app>
<AuthComp ref="authComp" app="camera" @setUser="setUser" />
</div>
</template>

<script>
import AuthComp from "../../../@global-component/auth-comp";
export default {
    components: {
        AuthComp
    },
    data() {
        return {
            loaded: false,
            selectedLocale: "en",
            itemsLocale:[
            {text: "EN", value: "en"},
            {text: "VI", value: "vi"},
            {text: "中文", value: "cn"},
            ],
            activeUser: {},
            clipped: false,
            drawer: false,
            fixed: false,
            items: [{
                icon: 'mdi-monitor-dashboard',
                title: 'index',
                to: './',
                role: ['review', 'admin']
            }, 
            // {
            //     icon: 'mdi-cloud-upload-outline',
            //     title: 'Upload photo',
            //     to: './upload-photo',
            //     role: ['review', 'admin', 'user']
            // }, 
            ],
            miniVariant: false,
            right: true,
            rightDrawer: false,
            title: this.$t("appname"),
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
            this.loaded = true;
            // Handle remember me
            if (this.rememberMe) {
                this.$session.set('camera-remember', {
                    u: this.username,
                    p: this.password
                });
            }
            this.$router.push('./');
        },
        showSnackBar(msg, timeout) {
            this.snackBar = true;
            this.snackBarText = msg;
            setTimeout(() => {
                this.snackBar = false;
                this.snackBarText = null;
            }, timeout);
        },
        doLogout() {
            let c = confirm('Are you sure ?');
            if (c) {
                this.$session.remove('camera');
                localStorage.clear();
                this.$router.push('/');
                window.location.reload();
            }
        },
        locale(tg) {            
            this.$i18n.setLocale(tg);
            $nuxt.$emit("change-locale", tg);
            this.$vuetify.lang.current = tg;
        },
        
        
    },
    computed: {
        renderMenu() {
            let _t = this.items;
            if (this.$session.has('camera')) {
                let thisRole = this.$session.get('camera').app_roles.role;
                _t = _t.filter(x => x.role.includes(thisRole));
                return _t;
            }
        }
    },
    mounted() {
        if (this.$session.has('camera')) {
            this.activeUser = this.$session.get('camera');
            console.log("activeUser", this.activeUser);
            
        }
    },
    
}
</script>

<style scoped>

</style>

<i18n>
    {
        "en": {
            "dash": "Index",
            "logout" : "Logout",
            "appname" : "VG - PHOTO REVIEW",
            "confirm_logout":"Want to logout ?",
            "hi":"Hi"
            
        },
        "cn": {
            "dash": "主控板",
            "logout" : "登出",
            "appname" : "VG - 照片審核",
            "confirm_logout":"確定登出？",
            "hi":"你好"
            
            
        },
        "vi": {
            "dash": "Bảng điều khiển",
            "logout" : "Đăng xuất",
            "appname" : "VG - Phê duyệt ảnh",
            "confirm_logout":"Bạn muốn đăng xuất?",
            "hi":"Hi"
        }
    }
</i18n>
