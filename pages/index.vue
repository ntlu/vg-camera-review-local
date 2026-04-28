<template>
    <v-container style="max-width: 100%; padding: 2px;">
        <div v-if="!activeUser || !activeUser.app_roles" class="d-flex justify-center align-center" style="height: 80vh; flex-direction: column;">
            <v-progress-circular indeterminate color="orange" size="64"></v-progress-circular>
            <span class="mt-4">{{ $t('Please wait for data loading....') }}</span>
        </div>
        
        <v-card v-else outlined class="mx-auto" :class="$vuetify.breakpoint.xs ? 'mt-0' : ($vuetify.breakpoint.sm ? 'mt-1' : 'mt-3')">
            <!-- Sử dụng v-row và v-col để responsive phần header và filter -->
            <v-card-title class="d-flex justify-space-between" style="flex-wrap: wrap;" :class="$vuetify.breakpoint.xs ? 'pa-0' : ($vuetify.breakpoint.sm ? 'pa-1' : '')">
                
                <v-col cols="6" :style="$vuetify.breakpoint.xs ? 'padding: 2px;' : ($vuetify.breakpoint.sm ? 'padding: 4px;' : '')">
                    <div class="text-uppercase font-weight-light d-flex justify-space-between">
                        <!-- Chuyển đổi giữa v-btn-toggle và v-select dựa trên kích thước màn hình -->
                        <v-btn-toggle dense v-model="filterToggle" style="color: white" class="d-flex flex-wrap" v-if="$vuetify.breakpoint.mdAndUp">
                            <v-btn style="border-color: rgb(0 0 0 / 18%) !important;" :outlined="filterToggle === 0 ? false : true" color="pink">
                                {{ $t("TO DO") }} <span class="orange--text">( {{ todoCountComp }} )</span>
                            </v-btn>
                            <v-btn style="border-color: rgb(0 0 0 / 18%) !important;" :outlined="filterToggle === 1 ? false : true" color="success">
                                {{ $t("Approve") }}
                            </v-btn>
                            <v-btn style="border-color: rgb(0 0 0 / 18%) !important;" :outlined="filterToggle === 2 ? false : true" color="orange">
                                {{ $t("Waiting PS")}} <span class="error--text">( {{ waitingPSComp }} )</span>
                            </v-btn>
                            <v-btn style="border-color: rgb(0 0 0 / 18%) !important;" :outlined="filterToggle === 3 ? false : true" color="blue" :class="(waitingBadgeComp)?'pl-5':''">
                                {{ $t('Waiting dept') }} <span class="error--text">( {{ waitingBadgeComp }} )</span>
                            </v-btn>
                            <v-btn style="border-color: rgb(0 0 0 / 18%) !important;" :outlined="filterToggle === 4 ? false : true" color="error">
                                {{ $t('Decline') }}
                            </v-btn>
                            <v-btn style="border-color: rgb(0 0 0 / 18%) !important;" :outlined="filterToggle === 5 ? false : true" color="primary">
                                {{ $t('All') }}
                            </v-btn>
                        </v-btn-toggle>
                        
                        <!-- Chuyển sang v-select nếu là thiết bị di động -->
                        <v-select class="pt-1 mr-2" hide-detail  v-if="$vuetify.breakpoint.mdAndDown" v-model="filterToggle" :items="filterOptions" item-text="label" item-value="value" dense outlined>
                        </v-select>
                    </div>
                </v-col>
                
                
                <!-- Tìm kiếm -->
                <v-col cols="6" sm="6" m class="d-flex justify-end" :style="$vuetify.breakpoint.xs ? 'padding: 2px;' : ($vuetify.breakpoint.sm ? 'padding: 4px;' : '')">
                    <v-text-field
                    v-model="search"
                    outlined
                    dense
                    hide-details
                    :label="$t('search')"
                    style="max-width: 200px;"
                    ></v-text-field>
                    
                    <v-btn
                    @click="getData()"
                    class="ml-2"
                    color="success"
                    >
                    <v-icon>
                        mdi-reload
                    </v-icon>
                    <span v-if="$vuetify.breakpoint.mdAndUp">{{$t('Update')}}</span>
                </v-btn>
                
            </v-col>
        </v-card-title>
        
        <v-divider></v-divider>
        
        <!-- Bảng dữ liệu -->
        <div>
            <v-row>
                <v-col cols="12">
                    <v-data-table :headers="headers" :items="filteredData" :footer-props="{ 'items-per-page-text': $t('Rows per page') }">
                        <template v-slot:[`header.username`]>
                            {{ $t("Taken by") }}
                        </template>
                        <template v-slot:[`header.dept`]>
                            <div class="d-flex" style="align-items: center">
                                {{ $t("From dept") }} 
                                <v-select
                                v-model="selectedDept"
                                style="max-width: 111px; height: 34px; margin-left: 5px; font-size: 12px;"
                                hide-details
                                dense clearable
                                :items="itemsFilterDept"
                                :label="$t('Filter Dept')"
                                class="small-label"
                                ></v-select>
                            </div>
                        </template>
                        
                        <template v-slot:[`item.reason`]="{ item }">
                            <v-tooltip top color="black">
                                <template v-slot:activator="{ on, attrs }">
                                    <v-btn text v-bind="attrs" v-on="on" small label color="primary" class="mb-1;" style="padding: 0">
                                        <span style="max-width: 180px" class="d-inline-block text-truncate">
                                            {{
                                                Array.isArray(item.reason)
                                                ? item.reason.map(x => x[$i18n.locale]).join(', ')
                                                : ''
                                            }}
                                        </span>
                                    </v-btn>
                                </template>
                                <span
                                v-for="(reason, index) in (Array.isArray(item.reason) ? item.reason : [])"
                                :key="index"
                                >
                                <span>{{ reason[$i18n.locale] }}</span>
                                <!-- Thêm dấu ',' nếu không phải phần tử cuối cùng -->
                                <span v-if="index < item.reason.length - 1">, </span>
                                <!-- Thêm xuống hàng nếu không phải phần tử cuối cùng -->
                                <br v-if="index < item.reason.length - 1" />
                            </span>
                        </v-tooltip>
                    </template>
                    
                    <template v-slot:[`item.xid`]="{ item }">
                        <span >{{ item.pid }}</span>
                    </template>
                    <template v-slot:[`item.count_img`]="{ item }">
                        <div class="d-flex">
                            <div v-if="item.count_img"> 
                                <v-icon color="blue">mdi-image</v-icon> 
                                <strong>{{ item.count_img }}</strong>
                            </div>
                            
                            <div v-if="item.count_video" style="margin-left: 10px;"> 
                                <v-icon color="orange">mdi-video</v-icon> 
                                <strong>{{ item.count_video }}</strong>
                            </div>
                        </div>
                    </template>
                    <template v-slot:[`item.username`]="{ item }">
                        <span class="text-uppercase">{{ item.empno }} - {{ item.name }}</span>
                    </template>
                    <template v-slot:[`item.jDeptLogs`]="{ item }">
                        <div v-if="item.jDeptLogs" style="font-size: 13px;">
                            <div>{{ item.jDeptLogs.who }} - {{ item.jDeptLogs.name }}</div>
                            <div class="caption">{{ item.jDeptLogs.when }}</div>
                        </div>
                    </template>
                    <template v-slot:[`item.jPsLogs`]="{ item }">
                        <div v-if="item.jPsLogs" style="font-size: 13px;">
                            <div>{{ item.jPsLogs.who }} - {{ item.jPsLogs.name }}</div>
                            <div class="caption">{{ item.jPsLogs.when }}</div>
                        </div>
                    </template>
                    <template v-slot:[`item.status`]="{ item }">
                        <v-tooltip bottom color="black" v-if="getApprovers(item).length > 0">
                            <template v-slot:activator="{ on, attrs }">
                                <v-chip 
                                    v-bind="attrs"
                                    v-on="on"
                                    class="text-capitalize" 
                                    small 
                                    :color="(item.status === 'waiting')?'primary':(item.status === 'review')?'orange':(item.status === 'decline')?'error':'success'" 
                                    dark
                                >
                                    {{item.status === 'waiting' ? $t('Waiting dept') : item.status === 'review' ? $t('Waiting PS') : item.status === 'decline' ? $t('Decline') : $t('Approved')}}
                                </v-chip>
                            </template>
                            <div v-for="(name, index) in getApprovers(item)" :key="index">
                                {{ name }}
                            </div>
                        </v-tooltip>
                        <v-chip v-else class="text-capitalize" small :color="(item.status === 'waiting')?'primary':(item.status === 'review')?'orange':(item.status === 'decline')?'error':'success'" dark>
                            {{item.status === 'waiting' ? $t('Waiting dept') : item.status === 'review' ? $t('Waiting PS') : item.status === 'decline' ? $t('Decline') : $t('Approved')}}
                        </v-chip>
                    </template>
                    
            
            <!-- :disabled="isReviewButtonDisabled(item)"  -->
            <template v-slot:[`item.pid`]="{ item }">
                <v-btn 
                small 
                color="primary" 
                :to="`/review?pid=${item.pid}`"
                >
                {{$t('Review')}}
            </v-btn>
        </template>
    </v-data-table>
</v-col>
</v-row>

<v-snackbar v-model="snackBar" right bottom color="deep-purple accent-4" elevation="24">
    {{ snackBarText }}
</v-snackbar>
</div>
</v-card>

</v-container>
</template>

<script>
    
    export default {
        data() {
            return {
                api: '/api/camera-api/',
                showTooltip: false,
                search:"",
                snackBar: false,
                snackBarText: null,
                filterToggle: 0,
                filterType: "photo",
                activeUser: null,
                items: [],
                dataAppFlow: [],
                managerPS: [],
                selectedDept: null,
                itemsFilterDept: [],
                loading: true,
            }
        },
        
        methods: {
            extractCameraRole(user) {
                if (!user) return null;
                
                // Trường hợp 1: Đã có app_roles chuẩn rồi
                if (user.app_roles && (user.app_roles.app === 'camera' || user.app_roles.app === 'aw-camera') && user.app_roles.role) {
                    return user.app_roles;
                }

                let roles = [];
                try {
                    // 1. Phân tích app_roles (có thể là object, string JSON, hoặc array)
                    if (typeof user.app_roles === 'string') {
                        roles = JSON.parse(user.app_roles);
                    } else if (Array.isArray(user.app_roles)) {
                        roles = user.app_roles;
                    } else if (user.app_roles && user.app_roles.role) {
                        roles = [user.app_roles];
                    }

                    // 2. Bổ sung từ limit_role nếu có
                    if (user.limit_role) {
                        const limitRoles = typeof user.limit_role === 'string' ? JSON.parse(user.limit_role) : user.limit_role;
                        if (Array.isArray(limitRoles)) {
                            roles = roles.concat(limitRoles);
                        }
                    }

                    // 3. Fallback: Nếu có role ở top-level (như trong log)
                    if (user.role && !roles.some(x => (x.app === 'camera' || x.app === 'aw-camera'))) {
                        roles.push({ app: 'camera', role: user.role });
                    }
                } catch (e) {
                    console.error("Error parsing roles", e);
                }

                if (!Array.isArray(roles)) roles = (roles) ? [roles] : [];

                // Ưu tiên: admin > review > user
                const found = roles.find(x => (x.app === 'camera' || x.app === 'aw-camera') && x.role === 'admin') ||
                              roles.find(x => (x.app === 'camera' || x.app === 'aw-camera') && x.role === 'review') ||
                              roles.find(x => (x.app === 'camera' || x.app === 'aw-camera')) || 
                              null;
                
                return found;
            },

            isReviewButtonDisabled(item) {
                // Nếu user có vai trò admin hoặc là chủ của item
                if (this.appRoleComp === 'admin' || (this.activeUser && this.activeUser.empno === item.empno)) {
                    return false;
                }

                let dataFlow = item.dataFlow;
                if (typeof dataFlow === 'string') {
                    try {
                        dataFlow = JSON.parse(dataFlow);
                    } catch (e) {
                        dataFlow = null;
                    }
                }
                if (!Array.isArray(dataFlow) || dataFlow.length === 0) return true;

                const empno = this.activeUser ? this.activeUser.empno : null;
                const dept = item.dept;

                // Hàm kiểm tra quyền dựa trên level flow
                const checkPermission = (level) => {
                    if (!level || !level.managers || !empno) return false;
                    return level.managers.some(manager => {
                        const isManager = manager.empno === empno;
                        const isDeputy = manager.deputies && manager.deputies.some(deputy => deputy.empno === empno && (deputy.status === true || deputy.status === 1));
                        
                        if (isManager) return true;
                        if (isDeputy) {
                            // Đối với ps_manager (Chủ quản ANSP), deputy thường có quyền toàn cục hoặc theo đúng danh sách được giao trong dataFlow
                            if (level.lvl_code === 'ps_manager') return true;

                            const depts = manager.dept_code || manager.dept || [];
                            // Nếu không giới hạn bộ phận hoặc bộ phận của item nằm trong danh sách được phép
                            return depts.length === 0 || depts.includes(dept);
                        }
                        return false;
                    });
                };

                // Xác định lvl_code cần kiểm tra dựa trên trạng thái hiện tại của item
                let targetLvlCode = '';
                if (item.status === 'waiting') {
                    targetLvlCode = 'dept_manager';
                } else if (item.status === 'review') {
                    targetLvlCode = 'ps_manager';
                }

                if (targetLvlCode) {
                    const level = dataFlow.find(d => d.lvl_code === targetLvlCode);
                    return !checkPermission(level);
                }
                
                return true;
            },
            
            async getData(newUser = null) {
                const user = newUser || this.activeUser;
                if (!user || !user.app_roles) {
                    console.log("getData skipped: user or app_roles missing", user);
                    return;
                }
                const role = user.app_roles.role;
                // console.log("--- getData calling --- ");
                // console.log("Target Role:", role);
                // console.log("Target User ID:", user.empno);
                // console.log("Target Dept:", user.dept);

                await this.$axios.post(this.api + 'photoDashboardData', {
                    role: role,
                    dept: user.dept,
                    high_dept: user.high_dept
                }).then(res => {
                    if (res.status === 200) {
                        console.log("Data received successfully for role:", role);
                        let data = res.data;
                        data.forEach(item => {
                            if (typeof item.reason === 'string') {
                                try {
                                    item.reason = JSON.parse(item.reason);
                                } catch (e) {
                                    item.reason = [];
                                }
                            }
                            
                            if (!Array.isArray(item.reason)) {
                                item.reason = [];
                            }
                            // Dữ liệu count_img và count_video hiện đã được trả về trực tiếp từ server
                        });
                        
                        if (role === 'admin') {
                            this.items = data;
                        } else {
                            this.items = data.filter(item => item.high_dept.trim().toLowerCase() === user.high_dept.trim().toLowerCase());
                            // let managers = this.dataAppFlow.flatMap(flow => flow.managers);
                            // const isUserInManagers = managers.some(manager => manager.empno === user.empno);
                            // if (isUserInManagers) {
                            //     this.items = data.filter(item => {
                            //         return managers.some(manager => {
                            //             return manager.dept.some(dept => dept.trim().toLowerCase() === item.dept.trim().toLowerCase());
                            //         });
                            //     });
                            // } else {
                            //     this.items = data.filter(item => {
                            //         return item.dept.trim().toLowerCase() === user.dept.trim().toLowerCase();
                            //     });
                            // }

                        }
                        this.itemsFilterDept = [...new Set(data.map(item => item.dept.trim()))];
                        this.snackBar = false;
                        this.setFilterByCondition(user);
                    }
                }).catch(err => {
                    console.log("getData ERROR:", err);
                });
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
            setFilterByCondition(targetUser = null) {
                console.log("targetUser:", targetUser);
                
                const user = targetUser || this.activeUser;
                if (!user || !user.empno) return;
                
                // 1. Kiểm tra xem user có nằm trong managerPS hoặc là deputy của họ không
                const isPSManager = this.managerPS && this.managerPS.some(m => 
                    m.empno === user.empno || 
                    (m.deputies && m.deputies.some(d => d.empno === user.empno && (d.status === true || d.status === 1)))
                );

                if (this.todoCountComp > 0) {
                    this.filterToggle = 0; // TO DO
                } else if (isPSManager) {
                    this.filterToggle = 2; // Waiting PS
                } else {
                    this.filterToggle = 3; // Waiting Dept
                }

                // 2. Chuyển sang "All" nếu filteredData không có dữ liệu cho filter vừa chọn
                this.$nextTick(() => {
                    if (this.filteredData && this.filteredData.length === 0) {
                        this.filterToggle = 5; // All
                    }
                });
            },
            async declineById(){
                
            },
            getApprovers(item) {
                let dataFlow = item.dataFlow;
                if (typeof dataFlow === 'string') {
                    try {
                        dataFlow = JSON.parse(dataFlow);
                    } catch (e) {
                        dataFlow = null;
                    }
                }
                if (!dataFlow || !item.status) return [];

                let lvlCode = '';
                if (item.status === 'waiting') {
                    lvlCode = 'dept_manager';
                } else if (item.status === 'review') {
                    lvlCode = 'ps_manager';
                } else {
                    return [];
                }

                const flow = dataFlow.find(f => f.lvl_code === lvlCode);
                if (!flow || !flow.managers) return [];

                let names = [];
                flow.managers.forEach(manager => {
                    names.push(manager.name);
                    if (manager.deputies) {
                        manager.deputies.filter(d => d.status === true || d.status === 1).forEach(deputy => {
                            names.push(deputy.name);
                        });
                    }
                });
                return names;
            }
 
        },
        computed: {
            
            filterOptions(){
                return [
                { label: `${this.$t("TO DO")} (${this.todoCountComp})`, value: 0 },
                { label: this.$t("Approve"), value: 1 },
                { label: `${this.$t("Waiting PS")} (${this.waitingPSComp})`, value: 2 },
                { label: `${this.$t("Waiting dept")} (${this.waitingBadgeComp})`, value: 3 },
                { label: this.$t("Decline"), value: 4 },
                { label: this.$t("All"), value: 5 }
                ];
            },
            headers(){
                return [{
                    text: 'ID',
                    value: 'xid',
                    sortable: false
                    
                },
                {
                    text: this.$t('Taken by'),
                    value: 'username',
                    sortable: false
                },
                {
                    text: this.$t('From dept'),
                    value: 'dept',
                    align: 'center',
                    sortable: false
                },
                {
                    text: this.$t('Quantity'),
                    value: 'count_img',
                    sortable: false
                },
                {
                    text: this.$t('Submited at'),
                    value: 'created_at',
                    align: 'center',
                    sortable: false
                },
                {
                    text: this.$t('Status'),
                    value: 'status',
                    align: 'center',
                    sortable: false
                },
                {
                    text: this.$t('Reason'),
                    value: 'reason',
                    align: 'center',
                    sortable: false
                },
                {
                    text: this.$t("Dept approval"),
                    value: 'jDeptLogs',
                    align: 'center',
                    sortable: false
                },
                {
                    text: this.$t("PS approval"),
                    value: 'jPsLogs',
                    align: 'center',
                    sortable: false
                },
                {
                    text: this.$t('Action'),
                    value: 'pid',
                    align: 'center',
                    sortable: false
                }
                ]
            },
            renderData() {
                if (this.items) {
                    let r = this.items;
                    let stat = ['todo', 'approve', 'review', 'waiting', 'decline', 'all'];

                    r.forEach(x => {
                        if (x.dept_logs && typeof x.dept_logs === 'string') {
                            try { x.jDeptLogs = JSON.parse(x.dept_logs); } catch (e) { x.jDeptLogs = null; }
                        } else { x.jDeptLogs = x.dept_logs; }
                        
                        if (x.ps_logs && typeof x.ps_logs === 'string') {
                            try { x.jPsLogs = JSON.parse(x.ps_logs); } catch (e) { x.jPsLogs = null; }
                        } else { x.jPsLogs = x.ps_logs; }
                    });
                    
                    const s = stat[this.filterToggle];
                    if (s === 'all') {
                        return r;
                    } else if (s === 'todo') {
                        return this.todoItems;
                    } else {
                        return r.filter(x => x.status === s);
                    }
                } else {
                    return [];
                }
            },
            
            filteredData() {
                const search = this.search.toLowerCase();
                
                return this.renderData
                .filter(item => {
                    // Nếu có selectedDept thì lọc theo dept tương ứng
                    if (this.selectedDept) {
                        return item.dept.toLowerCase() === this.selectedDept.toLowerCase();
                    }
                    return true; // Nếu không có selectedDept thì trả về tất cả
                })
                .filter(item => {
                    // Lọc theo từ khóa tìm kiếm
                    return item.name.toLowerCase().includes(search) ||
                    item.empno.toLowerCase().includes(search) ||
                    item.xid.toString().includes(search) ||
                    item.username.toLowerCase().includes(search) ||
                    item.dept.toLowerCase().includes(search);
                });
            },
            
            appRoleComp() {
                if (this.activeUser && this.activeUser.app_roles) {
                    return this.activeUser.app_roles.role;
                } else {
                    return null;
                } 
            },
            
            waitingBadgeComp() {
                if (this.items.length) {
                    return this.items.filter(x => x.status === 'waiting').length;
                }
            },
            waitingPSComp() {
                if (this.items.length) {
                    return this.items.filter(x => x.status === 'review').length;
                }
            },
            todoItems() {
                if (!this.items || !this.activeUser) return [];
                return this.items.filter(item => {
                    // Chấp nhận cả trạng thái 'waiting' (chờ BP) và 'review' (chờ PS)
                    if (item.status !== 'waiting' && item.status !== 'review') return false;
                    
                    let dataFlow = item.dataFlow;
                    if (typeof dataFlow === 'string') {
                        try {
                            dataFlow = JSON.parse(dataFlow);
                        } catch (e) {
                            dataFlow = null;
                        }
                    }
                    if (!Array.isArray(dataFlow) || dataFlow.length === 0) return false;

                    const empno = this.activeUser.empno;
                    const dept = item.dept;
                    
                    // Chọn lvl_code mục tiêu dựa trên status
                    let targetLvlCode = '';
                    if (item.status === 'waiting') {
                        targetLvlCode = 'dept_manager';
                    } else if (item.status === 'review') {
                        targetLvlCode = 'ps_manager';
                    }

                    const level = dataFlow.find(d => d.lvl_code === targetLvlCode);

                    if (!level || !level.managers || !empno) return false;
                    return level.managers.some(manager => {
                        const isManager = manager.empno === empno;
                        const isDeputy = manager.deputies && manager.deputies.some(deputy => deputy.empno === empno && (deputy.status === true || deputy.status === 1));
                        
                        if (isManager) return true;
                        if (isDeputy) {
                            // Đối với ps_manager, deputy có quyền xem/phê duyệt tương tự manager
                            if (targetLvlCode === 'ps_manager') return true;

                            const depts = manager.dept_code || manager.dept || [];
                            // Nếu không giới hạn bộ phận hoặc bộ phận của item nằm trong danh sách được phép
                            return depts.length === 0 || depts.includes(dept);
                        }
                        return false;
                    });
                });
            },
            todoCountComp() {
                return this.todoItems.length;
            },
        },
        watch: {
            activeUser: {
                handler(val) {
                    if (val && val.empno && val.app_roles && val.app_roles.role) {
                        // console.log("activeUser watch trigger. New role:", val.app_roles.role);
                        this.getData(val);
                    }
                },
                deep: true,
                immediate: true
            }
        },
        created() {
            this.$nuxt.$on('setUser', (user) => {
                let appRole = this.extractCameraRole(user);
                console.log("setUser global event received. Role:", appRole?.role);
                this.activeUser = { ...user, app_roles: appRole };
            });
        },
        beforeDestroy() {
            this.$nuxt.$off('setUser');
        },
        mounted() {
            this.$nextTick(() => {
                const user = this.$session.get('camera');
                if (user) {
                    let appRole = this.extractCameraRole(user);
                    // console.log("activeUser found in session (mounted):", user.empno, "Role:", appRole?.role);
                    this.activeUser = { ...user, app_roles: appRole };
                    // console.log("activeUser (mounted):", this.activeUser);
                } else {
                    console.log("Index page mounted, waiting for setUser event...");
                }
            });
        },
    }
</script>
<style>
    .selected-btn {
        background-color: orange !important;
        color: white !important;
    }
    .tooltip-text {
        display: inline-block;
        max-width: 80px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        cursor: pointer;
    }
    
    tr.v-data-table__mobile-table-row:nth-child(even) {
        background-color: #d2ebda;
    }
    
    .v-data-table > .v-data-table__wrapper .v-data-table__mobile-row {
        height: auto;
        height: initial;
        min-height: 30px;
        padding-bottom: 10px;
        
    }
    tr.v-data-table__mobile-table-row {
        border: 1px solid #333;
    }
    
    
    .v-text-field__details {
        display: none;
    }
    
    .container.container--fluid {
        padding: 2px;
    }
    
    .v-data-table th, td{
        white-space: nowrap;
    }
    .small-label .v-label {
        font-size: 12px;
    }
</style>
<i18n>
    {
        "en": {
            "TO DO": "TO DO",
            "Approve": "Approve",
            "Approved": "Approved",
            "Waiting PS": "Waiting PS",
            "Waiting dept": "Waiting dept",
            "Decline": "Decline",
            "All": "All",
            "Taken by": "Taken by",
            "From dept": "From dept",
            "Submited at": "Submited at",
            "Status": "Status",
            "Dept approval": "Dept approval",
            "PS approval": "PS approval",
            "Action": "Action",
            "Review": "Review",
            "Rows per page": "Rows per page",
            "search": "search",
            "Quantity": "Quantity",
            "Filter Dept": "Filter Dept",
            "Update": "Update",
            "hi":"Welcome"
        },
        "cn": {
            "TO DO": "待办",
            "Approve": "批准",
            "Approved": "已批准",
            "Waiting PS": "等待PS",
            "Waiting dept": "等待部门",
            "Decline": "拒绝",
            "All": "全部",
            "Taken by": "拍摄者",
            "From dept": "来自部门",
            "Submited at": "提交于",
            "Reason": "原因",
            "Status": "状态",
            "Dept approval": "部门批准",
            "PS approval": "PS批准",
            "Action": "操作",
            "Review": "看",
            "Rows per page": "每页行数",
            "search": "搜索",
            "Quantity": "数量",
            "Filter Dept": "过滤部门",
            "Update": "更新",
            "hi":"你好"
            
            
        },
        "vi": {
            "TO DO": "CẦN LÀM",
            "Filter Dept": " lọc BP",
            "Quantity": "Số lượng",
            "Approve": "Phê duyệt",
            "Approved": "Đã phê duyệt",
            "Waiting PS": "Chờ PS",
            "Waiting dept": "Chờ bộ phận",
            "Decline": "Từ chối",
            "All": "Tất cả",
            "Taken by": "Người chụp",
            "From dept": "Từ bộ phận",
            "Submited at": "Đã gửi lúc",
            "Reason": "Lý do",
            "Status": "Trạng thái",
            "Dept approval": "Phê duyệt BP",
            "PS approval": "Phê duyệt PS",
            "Action": "Hành động",
            "Review": "Xem",
            "Rows per page": "Dòng mỗi trang",
            "search": "Tìm kiếm",
            "Update": "Cập nhật",
            "hi":"Hi"
        }
    }
</i18n>