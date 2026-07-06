<template>
  <v-container style="max-width: 100%; padding: 2px;">
    <!-- Bảng lọc dữ liệu -->
    <v-card outlined class="mb-4 mx-auto" style="max-width: 800px; border-radius: 10px;">
        <v-card-title class="pb-0" style="font-size: 16px; font-weight: bold; color: #424242;">
            <v-icon left color="primary">mdi-calendar-search</v-icon> Bộ lọc ngày tháng
        </v-card-title>
        <v-card-text>
            <v-row align="center" justify="center" class="mt-2">
                <v-col cols="12" sm="4">
                    <v-text-field v-model="startDate" label="Từ ngày" type="date" outlined dense hide-details prepend-inner-icon="mdi-calendar"></v-text-field>
                </v-col>
                <v-col cols="12" sm="4">
                    <v-text-field v-model="endDate" label="Đến ngày" type="date" outlined dense hide-details prepend-inner-icon="mdi-calendar"></v-text-field>
                </v-col>
                <v-col cols="12" sm="4">
                    <v-btn color="primary" @click="fetchMklinkWmData" :loading="loading" elevation="2" block>
                        <v-icon left>mdi-magnify</v-icon> Tìm kiếm
                    </v-btn>
                </v-col>
            </v-row>
        </v-card-text>
    </v-card>

    <v-row>
        <!-- Card 1: Báo cáo tổng hợp theo High Dept -->
        <v-col cols="12" md="5">
            <v-card class="elevation-2" style="border-radius: 10px; overflow: hidden;">
                <v-card-title class="d-flex justify-space-between align-center custom-card-title">
                    <span style="font-size: 16px;"><v-icon left color="blue darken-2">mdi-chart-pie</v-icon> Cấp sở</span>
                    <v-btn small outlined color="success" @click="exportCSV(highDeptData, 'High_Dept_Report.csv', ['high_dept', 'total_count'])">
                        <v-icon left>mdi-file-excel</v-icon> Xuất Excel
                    </v-btn>
                </v-card-title>
                <v-card-text class="pa-0">
                    <v-data-table
                        :headers="highDeptHeaders"
                        :items="highDeptData"
                        :items-per-page="5"
                        :loading="loading"
                        class="beautiful-table"
                    ></v-data-table>
                </v-card-text>
            </v-card>
        </v-col>

        <!-- Card 2: Báo cáo tổng hợp theo Dept -->
        <v-col cols="12" md="7">
            <v-card class="elevation-2" style="border-radius: 10px; overflow: hidden;">
                <v-card-title class="d-flex justify-space-between align-center custom-card-title">
                    <span style="font-size: 16px;"><v-icon left color="orange darken-2">mdi-chart-bar</v-icon> Phòng ban</span>
                    <v-btn small outlined color="success" @click="exportCSV(deptData, 'Dept_Report.csv', ['dept', 'high_dept', 'total_count'])">
                        <v-icon left>mdi-file-excel</v-icon> Xuất Excel
                    </v-btn>
                </v-card-title>
                <v-card-text class="pa-0">
                    <v-data-table
                        :headers="deptHeaders"
                        :items="deptData"
                        :items-per-page="5"
                        :loading="loading"
                        class="beautiful-table"
                    ></v-data-table>
                </v-card-text>
            </v-card>
        </v-col>

        <!-- Card 3: Chi tiết -->
        <v-col cols="12">
            <v-card class="elevation-2 mt-2" style="border-radius: 10px; overflow: hidden;">
                <v-card-title class="d-flex justify-space-between align-center custom-card-title" style="flex-wrap: wrap; gap: 10px;">
                    <span style="font-size: 16px;"><v-icon left color="green darken-2">mdi-table-large</v-icon> Báo cáo chi tiết</span>
                    <div class="d-flex align-center" style="gap: 15px; flex-wrap: wrap;">
                        <v-text-field
                            v-model="search"
                            append-icon="mdi-magnify"
                            label="Tìm kiếm nhanh..."
                            single-line
                            hide-details
                            outlined
                            dense
                            rounded
                            filled
                            background-color="grey lighten-4"
                            style="max-width: 300px;"
                        ></v-text-field>
                        <v-btn color="success" elevation="2" @click="exportCSV(mklinkData, 'Detailed_Report.csv', ['empno', 'name', 'dept', 'high_dept', 'item_count', 'created_at'])">
                            <v-icon left>mdi-file-excel</v-icon> Xuất Excel
                        </v-btn>
                    </div>
                </v-card-title>
                
                <v-card-text class="pa-0">
                    <v-data-table
                        :headers="headers"
                        :items="mklinkData"
                        :search="search"
                        :loading="loading"
                        loading-text="Đang tải dữ liệu..."
                        class="beautiful-table"
                        :items-per-page="10"
                    >
                    </v-data-table>
                </v-card-text>
            </v-card>
        </v-col>
    </v-row>
  </v-container>
</template>

<script>
    export default {
        data() {
            return {
                api: '/api/camera-api/',
                startDate: '2026-04-11',
                endDate: '2026-05-11',
                loading: false,
                search: '',
                mklinkData: [],
                headers: [
                    { text: 'Mã NV', value: 'empno' },
                    { text: 'Tên nhân viên', value: 'name' },
                    { text: 'Bộ phận', value: 'dept' },
                    { text: 'High Dept', value: 'high_dept' },
                    { text: 'Số lượng', value: 'item_count', align: 'end' },
                    { text: 'Ngày tạo', value: 'created_at' }
                ],
                highDeptHeaders: [
                    { text: 'High Dept', value: 'high_dept' },
                    { text: 'Tổng số lượng', value: 'total_count', align: 'end' }
                ],
                deptHeaders: [
                    { text: 'Dept', value: 'dept' },
                    { text: 'High Dept', value: 'high_dept' },
                    { text: 'Tổng số lượng', value: 'total_count', align: 'end' }
                ],
            }
        },
        
        methods: {
            async fetchMklinkWmData() {
                if (!this.startDate || !this.endDate) {
                    alert('Vui lòng chọn Từ ngày và Đến ngày');
                    return;
                }
                this.loading = true;
                try {
                    const response = await this.$axios.post(this.api + 'getMklinkWmData', {
                        start_date: this.startDate,
                        end_date: this.endDate
                    });
                    
                    if (response.status === 200) {
                        // Hỗ trợ cả 2 định dạng trả về từ API
                        const rawData = response.data.data ? response.data.data : response.data;
                        if (Array.isArray(rawData)) {
                            this.mklinkData = rawData;
                            console.log('MklinkWM Data loaded:', this.mklinkData.length, 'records');
                        }
                    }
                } catch (error) {
                    console.error('Lỗi khi lấy thông tin MklinkWM:', error);
                } finally {
                    this.loading = false;
                }
            },
            exportCSV(data, filename, fieldsToExport) {
                if (!data || !data.length) {
                    alert('Không có dữ liệu để xuất');
                    return;
                }
                
                // Lấy header dựa trên key truyền vào hoặc lấy từ object đầu tiên
                const keys = fieldsToExport || Object.keys(data[0]);
                const csvRows = [];
                
                // Dòng tiêu đề
                csvRows.push(keys.join(','));
                
                // Dữ liệu từng dòng
                for (const row of data) {
                    const values = keys.map(key => {
                        const cellVal = row[key] !== null && row[key] !== undefined ? row[key] : '';
                        // Escape quotes cho file CSV
                        const escaped = ('' + cellVal).replace(/"/g, '""');
                        return `"${escaped}"`;
                    });
                    csvRows.push(values.join(','));
                }
                
                const csvString = csvRows.join('\n');
                
                // Thêm BOM (\uFEFF) để Excel có thể hiển thị chính xác Tiếng Việt có dấu
                const blob = new Blob(['\uFEFF' + csvString], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement("a");
                const url = URL.createObjectURL(blob);
                link.setAttribute("href", url);
                link.setAttribute("download", filename);
                link.style.visibility = 'hidden';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
        },
        computed: {
            highDeptData() {
                const grouped = {};
                this.mklinkData.forEach(item => {
                    const key = item.high_dept || 'Unknown';
                    if (!grouped[key]) {
                        grouped[key] = { high_dept: key, total_count: 0 };
                    }
                    grouped[key].total_count += (item.item_count || 0);
                });
                // Sắp xếp giảm dần theo tổng số lượng
                return Object.values(grouped).sort((a, b) => b.total_count - a.total_count);
            },
            deptData() {
                const grouped = {};
                this.mklinkData.forEach(item => {
                    const key = item.dept || 'Unknown';
                    if (!grouped[key]) {
                        grouped[key] = { dept: key, high_dept: item.high_dept || 'Unknown', total_count: 0 };
                    }
                    grouped[key].total_count += (item.item_count || 0);
                });
                // Sắp xếp giảm dần theo tổng số lượng
                return Object.values(grouped).sort((a, b) => b.total_count - a.total_count);
            }
        },
        watch: {
          
        },
        created() {
           
        },
        beforeDestroy() {
        },
        mounted() {
            this.fetchMklinkWmData();
        },
    }
</script>
<style scoped>
/* Tuỳ chỉnh bảng Data Table */
.beautiful-table {
  border-radius: 0 0 8px 8px;
}
.beautiful-table ::v-deep .v-data-table-header {
  background-color: #f4f6f8;
}
.beautiful-table ::v-deep .v-data-table-header th {
  color: #1a237e !important;
  font-weight: 700 !important;
  text-transform: uppercase;
  font-size: 13px !important;
  letter-spacing: 0.5px;
}
.beautiful-table ::v-deep tbody tr:nth-of-type(even) {
  background-color: #fafafa;
}
.beautiful-table ::v-deep tbody tr:hover {
  background-color: #e3f2fd !important;
  transition: background-color 0.2s ease-in-out;
}

/* Tuỳ chỉnh tiêu đề card */
.custom-card-title {
  background-color: #ffffff;
  border-bottom: 1px solid #eeeeee;
  color: #333;
  font-weight: bold;
}
</style>
<i18n>
    {
        "en": {
        },
        "cn": {

        },
        "vi": {
           
        }
    }
</i18n>