<template>
    <v-app dark>
        <v-navigation-drawer color="#ff9800e0" dark v-model="drawer" :mini-variant="miniVariant" :clipped="clipped" fixed app>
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
        <v-app-bar color="orange" dark dense :clipped-left="clipped" fixed app >
            <v-app-bar-nav-icon v-if="!isMobile" @click.stop="drawer = !drawer" />
            <v-toolbar-title v-if="!isMobile" style="color: white; font-weight: 500" v-text="$t('appname')" />
            
            <div v-if="isMobile">
                <v-select
                :items="itemsLocale"
                v-model="selectedLocale"
                @change="locale(selectedLocale)"
                hide-details
                dense
                style="max-width: 100px; z-index: 10000;"
                prepend-inner-icon="mdi-earth"
                >
                <!-- <template v-slot:prepend-inner>
                    <v-icon style="font-size: 16px;">mdi-earth</v-icon>
                </template> -->
            </v-select>
        </div>
            <v-spacer />
            
            <div v-if="!isMobile">
                <v-btn @click="locale('vi')" text>VI</v-btn>
                <v-btn @click="locale('en')" text>EN</v-btn>
                <v-btn @click="locale('cn')" text class="mr-10">中文</v-btn>
            </div>
        
        <label class=""
        >{{ $t("hi") }}: {{ this.$session.get("camera").name }} - 
        {{ this.$session.get("camera").dept }}</label>
        <!-- <v-btn  @click="doLogout()" outlined dark
        >{{ $t("logout") }}
        <v-icon right>mdi-logout-variant</v-icon>
    </v-btn>  -->
    <v-btn @click="doLogout()"  :outlined="!isMobile" :icon="isMobile"  dark>
        <template v-if="isMobile">
            <v-icon>mdi-logout-variant</v-icon>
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
</template>

<script>
export default {
    data() {
        return {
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
                title: 'Dashboard',
                to: './dashboard',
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
            isMobile: false,
        }
    },
    methods: {
        doLogout() {
            let c = confirm('Are you sure ?');
            if (c) {
                this.$session.remove('camera');
                this.$router.push('/');
            }
        },
        locale(tg) {            
            this.$i18n.setLocale(tg);
            $nuxt.$emit("change-locale", tg);
            this.$vuetify.lang.current = tg;
        },
        
        checkIsMobile() {
            this.isMobile = window.innerWidth <= 768; // Kích thước nhỏ hơn 768px được coi là di động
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
        this.checkIsMobile();
    },
    beforeDestroy() {
        window.removeEventListener('resize', this.checkIsMobile);
    },
}
</script>

<style scoped>
</style>

<i18n>
    {
        "en": {
            "dash": "Dashboard",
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
            "hi":"Xin chào"
        }
    }
</i18n>
