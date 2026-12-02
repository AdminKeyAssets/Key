<template>
    <div class="block" v-loading="loading">
        <div class="form-horizontal form-bordered">
            <div class="form-group">
                <label class="col-md-2 control-label">News module:</label>
                <div class="col-md-6">
                    <el-switch v-model="form.news_enabled" active-text="On" inactive-text="Off"></el-switch>
                </div>
            </div>

            <el-button type="primary" size="medium" icon="el-icon-check" :loading="saving" @click="save">
                Save
            </el-button>
        </div>
    </div>
</template>

<script>
import { responseParse } from '../../mixins/responseParse';
import { getData } from '../../mixins/getData';

export default {
    props: ['dataRoute', 'saveRoute'],
    data() {
        return {
            loading: true,
            saving: false,
            form: {
                news_enabled: false,
            },
        };
    },
    mounted() {
        getData({ method: 'GET', url: this.dataRoute }).then(response => {
            responseParse(response, false);
            if (response.status === 200) {
                this.form = { ...this.form, ...response.data.data.settings };
            }
            this.loading = false;
        });
    },
    methods: {
        save() {
            this.saving = true;
            getData({
                method: 'POST',
                url: this.saveRoute,
                data: { news_enabled: this.form.news_enabled ? 1 : 0 },
            }).then(response => {
                responseParse(response);
                if (response.status === 200) {
                    // The sidebar is server-rendered, so reload to show or hide the News menu
                    window.location.reload();
                }
                this.saving = false;
            });
        },
    },
};
</script>
