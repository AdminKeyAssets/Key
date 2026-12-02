<template>
    <div>
        <div class="col-xs-12">
            <div class="registration-btn project-title-buttons">
                <AssetMain
                    :routes="routes"
                    :updateData="updateData"
                    :investors="investors"
                    :item="this.form && this.form ? this.form : null"
                ></AssetMain>

                <div class="project-buttons">
                    <el-button type="primary" size="medium" icon="el-icon-check"
                               @click="save"
                               :disabled="loading"
                               style="margin: 21px 1rem">Save
                    </el-button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>

import {responseParse} from '../../../mixins/responseParse'
import {getData} from '../../../mixins/getData'
import {appendValue, fileOrUrl} from '../../../mixins/formData'

// The fields AssetController::saveAsset reads; anything else on the loaded record stays client-side
const SCALAR_FIELDS = [
    'id', 'address', 'agreement_date', 'agreement_status', 'area', 'asset_status', 'block', 'cadastral_number', 'city',
    'condition', 'currency', 'current_value', 'current_value_currency', 'delivery_condition_description', 'delivery_date',
    'developer_access', 'first_payment_date', 'flat_number', 'floor', 'investor_id', 'location', 'manager_id',
    'ownership_status', 'period', 'price', 'project_description', 'project_link', 'project_name',
    'renovation_agreement_date', 'renovation_agreement_name', 'renovation_first_payment_date', 'renovation_period',
    'renovation_status', 'renovation_total_price', 'total_floors', 'total_price', 'type',
];
const FILE_FIELDS = ['icon', 'floor_plan', 'flat_plan', 'ownership_certificate', 'renovation_agreement', 'current_value_attachment'];
const JSON_FIELDS = ['payments', 'rentals', 'renovation_payments'];
const LIST_FIELDS = ['investor_ids'];
const TENANT_FILE_FIELDS = ['passport', 'rent_agreement'];
const TENANT_SKIPPED_FIELDS = ['created_at', 'updated_at', 'deleted_at', 'asset_id', 'status'];
import AssetMain from "../partials/AssetMain.vue";

export default {
    components: {AssetMain},
    props: [
        'getSaveDataRoute',
        'id'
    ],
    data() {
        return {
            item: {},
            data: {},
            loading: false,
            routes: {},
            options: {},
            /** Form data*/
            form: {
                id: this.id ?? null
            },
            investors: {}

        }
    },
    created() {
        this.getSaveData();
    },
    methods: {
        /**
         *
         * Get save data.
         *
         * @returns {Promise<void>}
         */
        async getSaveData() {
            this.loading = true;

            await getData({
                method: 'POST',
                config: {
                    headers: {'content-type': 'multipart/form-data'}
                },
                url: this.getSaveDataRoute,
                data: this.form
            }).then(response => {
                // Parse response notification.
                responseParse(response, false);

                if (response.status === 200) {
                    // Response data.
                    let data = response.data.data;

                    this.routes = data.routes;
                    this.options = data.options;
                    this.investors = data.investors;

                    if (data.item) {
                        this.form = data.item;
                        if (data.item.files) {
                            const attachments = data.item.attachments;
                            this.form.attachments = data.item.files;
                            this.form.existingAttachments = attachments || [];
                        }
                        if (data.item.tenant) {
                            this.form.tenant = data.item.tenant;
                        }
                        if (data.item.rentals) {
                            this.form.rentals = data.item.rentals;
                        }
                    }
                    this.form.id = this.id ?? '';
                }
                this.loading = false
            })
        },

        async save() {
            if (!this.routes.save) {
                return responseParse({ status: 0, data: { message: 'The form did not load. Refresh the page and try again.' } });
            }

            this.loading = true;

            try {
                const response = await axios.post(this.routes.save, this.buildFormData());
                responseParse(response);
                setTimeout(() => {
                    window.location.href = '/assets/list';
                }, 1000);
            } catch (error) {
                this.loading = false;
                responseParse(error.response);
            }
        },

        buildFormData() {
            const form = this.form;
            const formData = new FormData();

            SCALAR_FIELDS.forEach(key => appendValue(formData, key, form[key]));
            FILE_FIELDS.forEach(key => appendValue(formData, key, fileOrUrl(form[key])));
            JSON_FIELDS.forEach(key => formData.append(key, JSON.stringify(form[key] || [])));
            LIST_FIELDS.forEach(key => appendValue(formData, key, (form[key] || []).join(',')));

            ['attachments', 'gallery'].forEach(key => {
                (form[key] || []).forEach((entry, index) => {
                    if (entry) {
                        formData.append(`${key}[${index}]`, fileOrUrl(entry));
                    }
                });
            });

            (form.extraDetails || []).forEach((detail, index) => {
                ['key', 'provider', 'value'].forEach(field => appendValue(formData, `extraDetails[${index}][${field}]`, detail[field]));
                if (detail.attachment) {
                    formData.append(`extraDetails[${index}][attachment]`, fileOrUrl(detail.attachment));
                }
            });

            (form.agreements || []).forEach((agreement, index) => {
                appendValue(formData, `agreements[${index}][name]`, agreement.name);
                if (agreement.attachment) {
                    formData.append(`agreements[${index}][attachment]`, fileOrUrl(agreement.attachment));
                }
            });

            // Empty tenant fields are still sent: the server reads them by key
            if (form.tenant) {
                Object.keys(form.tenant)
                    .filter(key => !TENANT_SKIPPED_FIELDS.includes(key))
                    .forEach(key => {
                        const value = TENANT_FILE_FIELDS.includes(key) ? fileOrUrl(form.tenant[key]) : form.tenant[key];
                        // Stored files are kept server-side unless replaced; loaded relations are not form fields
                        const isUnchangedFile = TENANT_FILE_FIELDS.includes(key) && !(value instanceof Blob);
                        const isRelation = value !== null && typeof value === 'object' && !(value instanceof Blob);
                        if (!isUnchangedFile && !isRelation) {
                            appendValue(formData, `tenant[${key}]`, value);
                        }
                    });
            }

            return formData;
        },

        /**
         *
         * @param data
         * @param key
         */
        updateData(data, key = null) {
            if (key) {
                this.$set(this.form, key, data);
            } else {
                this.form = data;
            }
        },
    }
}

</script>
