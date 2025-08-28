<template>
    <v-app dark>
        <!-- <v-navigation-drawer prominent color="#ff9800e0" dark v-model="drawer" :mini-variant="miniVariant" :clipped="clipped" fixed app>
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
        </v-navigation-drawer> -->
        <v-app-bar color="orange" dark dense :clipped-left="clipped" fixed app>
            <!-- <v-app-bar-nav-icon @click.stop="drawer = !drawer" /> -->
            <v-toolbar-title style="color: white; font-weight: 500" v-text="$t('appname')" />
            <v-spacer />
            <v-btn @click="locale('vi')" text>VI</v-btn>
            <v-btn @click="locale('en')" text>EN</v-btn>
            <v-btn @click="locale('cn')" text class="mr-10">中文</v-btn>
            <!-- <label class="mr-5"
            >{{ $t("hi") }}: {{ this.$session.get("camera").name }} - 
            {{ this.$session.get("camera").dept }}</label> -->
            <label class="mr-5">
                {{ $t("hi") }}: 
                {{ this.$session.get("camera")?.name ?? "nobody" }} - 
                {{ this.$session.get("camera")?.dept ?? "" }}
            </label>
            <v-btn  @click="doLogout()" outlined dark
            >{{ $t("logout") }}
            <v-icon right>mdi-logout-variant</v-icon>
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
</template>

<script>

export default {

    data() {
        return {
            activeUser: {},
            clipped: false,
            drawer: false,
            fixed: false,
            items: [{
                icon: 'mdi-monitor-dashboard',
                title: 'Dashboard',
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
            title: this.$t("appname")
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
        // doLogout() {
        //     let c = confirm('Are you sure ?');
        //     if (c) {
        //         this.$session.remove('camera');
        //         this.$router.push('./');
        //     }
        // },
        doLogout() {
            let c = confirm('Are you sure ?');
            if (c) {
                // URL hiện tại
                const currentUrl = window.location.href;
                
                // Kiểm tra URL có chứa pid không
                const urlParams = new URLSearchParams(window.location.search);
                const pid = urlParams.get('pid');
                
                // Xóa session
                this.$session.remove('camera');
                
                if (pid) {
                    this.$router.push(`./?pid=${pid}`);
                } else {
                    this.$router.push('./');
                }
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
        }else{
            const newUrl = `${window.location.origin}/camera/admin/?pid=${this.$route.query.pid}`;
            
            // Điều hướng người dùng về trang mới
            window.location.href = newUrl;
            return; // Dừng lại để không thực hiện các hàm khác
            
        }
    }
}
</script>

<i18n>
    {
        "en": {
            "dash": "Dashboard",
            "logout" : "Logout",
            "appname" : "VG - PHOTO REVIEW",
            "confirm_logout":"Want to logout ?",
            "hi":"Welcome"
            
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
            "hi":"Xin chào"
        }
    }
</i18n>
