<template>
    <div>
        <div class="block">
            <el-form v-loading="loading"
                     element-loading-text="Loading..."
                     element-loading-spinner="el-icon-loading"
                     element-loading-background="rgba(0, 0, 0, 0.0)"
                     ref="form" :model="form" class="form-horizontal form-bordered">

                <el-row>
                    <div class="form-group">
                        <label class="col-md-2 control-label">Project: </label>
                        <div class="col-md-6">
                            <el-autocomplete
                                class="inline-input"
                                v-model="form.project"
                                :fetch-suggestions="querySearchProjects"
                                placeholder="Type Project"
                                :trigger-on-focus="false"
                            ></el-autocomplete>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-2 control-label">Investor: </label>
                        <div class="col-md-6">
                            <el-autocomplete
                                class="inline-input"
                                v-model="form.investor"
                                :fetch-suggestions="querySearchInvestors"
                                placeholder="Type Investor"
                                :trigger-on-focus="false"
                            ></el-autocomplete>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-2 control-label">Asset Type:</label>
                        <div class="col-md-6 uppercase-medium">
                            <el-select
                                v-model="form.type"
                                :value="form.type"
                                filterable
                                placeholder="Select Type"
                            >
                                <el-option
                                    v-for="type in types"
                                    :key="type"
                                    :label="type"
                                    :value="type"
                                ></el-option>
                            </el-select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-2 control-label">Area (m2):</label>
                        <div class="col-md-6 uppercase-medium">
                            <input
                                class="form-control"
                                type="number"
                                :disabled="loading"
                                v-model="form.size"
                            />
                        </div>
                    </div>

                    <div class="form-group dashed">
                        <label class="col-md-2 control-label">M2 Price:</label>
                        <div class="col-md-6 uppercase-medium">
                            <input
                                class="form-control"
                                type="text"
                                :disabled="loading"
                                v-model.lazy="priceDisplay"
                            />
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-2 control-label">Total Price:</label>
                        <div class="col-md-6 uppercase-medium">
                            <input class="form-control" type="number" :disabled="loading"
                                   v-model="form.total_price"></input>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-2 control-label">Agreement Date:</label>
                        <div class="col-md-6 uppercase-medium">
                            <el-date-picker
                                v-model="form.agreement_date"
                                format="yyyy/MM/dd"
                                type="date"
                                value-format="yyyy/MM/dd"
                                placeholder="Pick an agreement date">
                            </el-date-picker>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-2 control-label">Agreement Status:</label>
                        <div class="col-md-6 uppercase-medium">
                            <el-select v-model="form.agreement_status"
                                       :value="form.agreement_status"
                                       filterable
                                       v-remove-readonly
                                       placeholder="Agreement Status">
                                <el-option
                                    v-for="status in agreementStatuses"
                                    :key="status"
                                    :label="status"
                                    :value="status">
                                </el-option>
                            </el-select>
                        </div>
                    </div>

                    <div class="form-group" v-if="isAdmin">
                        <label class="col-md-2 control-label">Select Manager: </label>
                        <div class="col-md-6">
                            <el-select v-model="form.admin_id" filterable
                                       v-remove-readonly
                                       placeholder="Manager">
                                <el-option
                                    v-for="manager in this.managers"
                                    :key="manager.id"
                                    :label="manager.full_name || (manager.name + ' ' + manager.surname)"
                                    :value="manager.id"
                                ></el-option>
                            </el-select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-md-2 control-label">Marketing Channel: </label>
                        <div class="col-md-6">
                            <el-input class="el-input--is-round" maxlength="150" show-word-limit :disabled="loading"
                                      v-model="form.marketing_channel"></el-input>
                        </div>
                    </div>

                    <template v-if="form.agreement_status === 'Installments'">

                        <div class="form-group">
                            <label class="col-md-2 control-label">Down Payment:</label>
                            <div class="col-md-6 uppercase-medium">
                                <input class="form-control" :disabled="loading" v-model="form.down_payment"></input>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="col-md-2 control-label">Period:</label>
                            <div class="col-md-6 uppercase-medium">
                                <el-select v-model="form.period"
                                           :value="form.period"
                                           filterable
                                           v-remove-readonly
                                           placeholder="Period">
                                    <el-option
                                        v-for="number in numbers"
                                        :key="number"
                                        :label="number"
                                        :value="number">
                                    </el-option>
                                </el-select>
                            </div>
                        </div>


                    </template>

                    <template v-if="this.canComplete">
                        <div class="form-group">
                            <label class="col-md-2 control-label">Commission:</label>
                            <div class="col-md-6 uppercase-medium">
                                <input class="form-control" type="number" :disabled="loading"
                                       v-model="form.commission"></input>
                            </div>
                        </div>

                        <template v-if="this.userId">
                            <div class="form-group">
                                <label class="col-md-2 control-label">Is Completed: </label>
                                <div class="col-md-6">
                                    <el-switch v-model="form.complete">
                                    </el-switch>
                                </div>

                            </div>

                            <div class="form-group dashed">
                                <label class="col-md-2 control-label">Attachment:</label>
                                <div class="col-md-6 uppercase-medium">
                                    <input type="file" :accept="documentAccept" @change="onAttachmentChange">
                                    <div v-if="form.attachment">
                                        <p v-if="form.attachment"><a :href="form.attachment" target="_blank">View
                                            Attachment</a></p>
                                        <el-button icon="el-icon-delete-solid" size="small" type="danger"
                                                   @click="removeAttachment"></el-button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </template>
                </el-row>

            </el-form>
        </div>
    </div>
</template>

<script>
import ClassicEditor from '@ckeditor/ckeditor5-build-classic';
import { DOCUMENT_ACCEPT } from '../../../mixins/fileAccept';

export default {
    props: [
        'routes',
        'updateData',
        'item',
        'investors',
        'projects',
        'canComplete',
        'userId',
        'managers',
        'isAdmin'
    ],
    data() {
        return {
            documentAccept: DOCUMENT_ACCEPT,
            form: {
                currency: "USD",
                size: 0,
                price: 0,
                total_price: 0,
                complete: false
            },
            loading: false,
            editor: ClassicEditor,
            types: {
                "Flat": "Flat",
                "Land": "Land",
                "Office": "Office",
                "Commercial Space": "Commercial Space",
                "Villa": "Villa"
            },
            agreementStatuses: {
                "Complete": "Complete",
                "Installments": "Installments"
            },
            currencies: {
                "USD": "USD",
                "GEL": "GEL",
            },
            numbers: this.getNumbersInRange(2, 50),
            updatingTotalPrice: false, // Flag to prevent recursion
            updatingSqmPrice: false,
        }
    },
    updated() {
        this.updateData(this.form);
    },
    computed: {
        priceDisplay: {
            get() {
                if (this.form.price === null || this.form.price === undefined) return '';
                return parseFloat(this.form.price).toFixed(2);
            },
            set(val) {
                const num = parseFloat(val);
                if (!isNaN(num)) {
                    this.form.price = num;
                }
            }
        }
    },
    watch: {
        'item'() {
            if (this.item) {
                this.form = this.item;
                this.form.complete = Boolean(this.item.complete === true || this.item.complete === "true" || this.item.complete === 1);
            }
        },
        'form.size'(newSize) {
            if (!this.updatingTotalPrice && !this.updatingSqmPrice) {
                this.calculateTotalPrice();
            }
        },
        'form.price'(newPrice) {
            if (!this.updatingTotalPrice && !this.updatingSqmPrice) {
                this.calculateTotalPrice();
            }
        },
        'form.total_price'(newTotalPrice) {
            if (!this.updatingTotalPrice && !this.updatingSqmPrice) {
                this.calculatePriceFromTotal();
            }
        }
    },
    methods: {
        querySearchProjects(queryString, cb) {
            let projects = this.projects || [];
            let results = queryString ? projects.filter(this.createFilter(queryString)) : projects;
            console.log(results); // Debugging
            cb(results);
        },
        querySearchInvestors(queryString, cb) {
            let investors = this.investors || [];
            let results = queryString ? investors.filter(this.createFilter(queryString)) : investors;
            console.log(results); // Debugging
            cb(results);
        },
        createFilter(queryString) {
            return (item) => {
                return item.value.toLowerCase().includes(queryString.toLowerCase());
            };
        },
        getNumbersInRange(start, end) {
            let numbers = [];
            for (let i = start; i <= end; i++) {
                numbers.push(i);
            }
            return numbers;
        },
        calculateTotalPrice() {
            if (this.form.size && this.form.price) {
                this.updatingTotalPrice = true;
                this.form.total_price = this.form.size * this.form.price;
                this.updatingTotalPrice = false;
            }
        },
        calculatePriceFromTotal() {
            if (this.form.size && this.form.total_price) {
                this.updatingSqmPrice = true;
                this.form.price = this.form.total_price / this.form.size;
                this.updatingSqmPrice = false;
            }
        },

        onAttachmentChange(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.form.attachment = file;
                };
                reader.onerror = (error) => {
                    console.error('Error loading file:', error);
                };
                reader.readAsDataURL(file);
            }
        },
        removeAttachment() {
            this.form.attachment = null;
        },

    }
}
</script>

