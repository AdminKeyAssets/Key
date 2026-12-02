<template>
    <div>

        <!-- Copy From Button -->
        <div class="form-group">
            <div @click="openModal" class="btn btn-primary">Copy From</div>
            <div v-if="!form.id" @click="saveProjectDetails" class="btn btn-warning" :class="{ disabled: isSavingProjectDetails }" style="margin-left: 10px;">Save Project Details</div>
        </div>

        <!-- Modal for Selecting Asset -->
        <el-dialog title="Select Asset" :visible.sync="isModalVisible" width="30%">
            <el-select v-model="selectedAsset" filterable placeholder="Select an asset" v-remove-readonly>
                <el-option v-for="asset in assets" :key="asset.id" :label="asset.project_name" :value="asset.project_name"></el-option>
            </el-select>
            <span slot="footer" class="dialog-footer">
                <el-button @click="isModalVisible = false">Cancel</el-button>
                <el-button type="primary" @click="copyAsset">Confirm</el-button>
            </span>
        </el-dialog>

        <!-- Upload Icon Section with Drag-and-Drop Reordering -->
        <div class="form-group dashed">
            <label class="col-md-1 control-label">Upload Icon:</label>
            <div class="col-md-10 uppercase-medium">
                <div class="upload-container">
                    <div class="drop-area"
                         @dragover.prevent
                         @dragleave.prevent
                         @drop.prevent="handleDrop"
                         @click="triggerInput">
                        <p>Drag your images here or click to upload</p>
                        <input type="file" multiple @change="handleFiles" ref="fileInput" style="display: none;" :accept="imageAccept">
                    </div>

                    <div class="preview">
                        <div
                            class="thumbnail"
                            v-for="(file, index) in files"
                            :key="index"
                            draggable="true"
                            @dragstart="onDragStart(index)"
                            @dragover.prevent
                            @drop="onDrop(index)"
                        >
                            <img v-if="file.preview" :src="file.preview" :alt="file.name" class="img-thumbnail">
                            <img v-else :src="file.image" :alt="file.name" class="img-thumbnail">
                            <div class="remove" @click="removeFile(index)">×</div>
                            <span class="move-to-front" @click="moveToFront(index)">
                                <i class="fa fa-arrow-up"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Other Project Fields -->
        <div class="form-group dashed">
            <label class="col-md-1 control-label">Project Name:</label>
            <div class="col-md-10 uppercase-medium">
                <input class="form-control" :disabled="loading" v-model="form.project_name" />
            </div>
        </div>

        <div class="form-group dashed">
            <label class="col-md-1 control-label">Project Description:</label>
            <div class="col-md-10 uppercase-medium">
                <el-input
                    type="textarea"
                    autosize
                    placeholder="Project Description"
                    :disabled="loading"
                    v-model="form.project_description">
                </el-input>
            </div>
        </div>

        <div class="form-group dashed">
            <label class="col-md-1 control-label">Project Link:</label>
            <div class="col-md-10 uppercase-medium">
                <input class="form-control" :disabled="loading" v-model="form.project_link" />
            </div>
        </div>

        <div class="form-group dashed">
            <label class="col-md-1 control-label">City:</label>
            <div class="col-md-10 uppercase-medium">
                <input class="form-control" :disabled="loading" v-model="form.city" />
            </div>
        </div>

        <div class="form-group dashed">
            <label class="col-md-1 control-label">Address:</label>
            <div class="col-md-10 uppercase-medium">
                <input class="form-control" :disabled="loading" v-model="form.address" />
            </div>
        </div>

        <div class="form-group dashed">
            <label class="col-md-1 control-label">Total Floors:</label>
            <div class="col-md-10 uppercase-medium">
                <input type="number" class="form-control" :disabled="loading" v-model="form.total_floors" />
            </div>
        </div>

        <div class="form-group dashed">
            <label class="col-md-1 control-label">Location:</label>
            <div class="col-md-10 uppercase-medium">
                <el-input
                    type="textarea"
                    autosize
                    placeholder="Embeded link for location"
                    :disabled="loading"
                    v-model="form.location">
                </el-input>
            </div>
        </div>

        <div class="form-group dashed">
            <label class="col-md-1 control-label">Delivery Date:</label>
            <div class="col-md-10 uppercase-medium">
                <el-date-picker
                    v-model="form.delivery_date"
                    format="yyyy/MM/dd"
                    type="date"
                    value-format="yyyy/MM/dd"
                    placeholder="Pick a delivery date">
                </el-date-picker>
            </div>
        </div>

    </div>
</template>

<script>
import axios from 'axios';
import MapMarker from "../../../../components/admin/MapMarker.vue";
import ImageModal from "../../../../components/admin/ImageModal.vue";
import { responseParse } from "../../../../mixins/responseParse";
import { IMAGE_ACCEPT } from "../../../../mixins/fileAccept";

export default {
    components: { ImageModal, MapMarker },
    props: ['form', 'loading', 'updateData', 'item'],
    data() {
        return {
            files: [],
            isModalVisible: false,
            assets: [],
            selectedAsset: null,
            isSavingProjectDetails: false,
            imageAccept: IMAGE_ACCEPT,
            dragIndex: null, // For dragging reorder
        };
    },
    watch: {
        form: {
            handler() {
                if (this.form.gallery) {
                    this.files = this.form.gallery.map(file => ({
                        ...file,
                        preview: file.preview || file.image || '',
                        name: file.name || file.fileName || ''
                    }));
                }
            },
            deep: true,
            immediate: true
        }
    },
    methods: {
        openModal() {
            this.isModalVisible = true;
            this.fetchAssets();
        },
        fetchAssets() {
            axios.get('/assets/names')
                .then(response => {
                    this.assets = response.data.data.assets;
                })
                .catch(error => {
                    console.error('Error fetching assets:', error);
                });
        },
        copyAsset() {
            if (this.selectedAsset) {
                axios.post(`/assets/clone/${this.selectedAsset}`)
                    .then(response => {
                        const data = response.data.data;
                        const asset = data.asset;
                        const gallery = data.gallery;

                        if (asset.project_name) this.form.project_name = asset.project_name;
                        if (asset.project_description) this.form.project_description = asset.project_description;
                        if (asset.project_link) this.form.project_link = asset.project_link;
                        if (asset.city) this.form.city = asset.city;
                        if (asset.address) this.form.address = asset.address;
                        if (asset.total_floors) this.form.total_floors = asset.total_floors;
                        if (asset.location) this.form.location = asset.location;
                        if (asset.delivery_date) this.form.delivery_date = asset.delivery_date;

                        if (gallery) {
                            this.form.gallery = gallery;
                            this.files = gallery.map(file => ({
                                ...file,
                                preview: file.preview || file.image || '',
                                name: file.name || file.fileName || ''
                            }));
                        }

                        this.$emit('update-form', { ...this.form });
                        this.isModalVisible = false;
                    })
                    .catch(error => {
                        console.error('Error cloning asset:', error);
                    });
            }
        },
        triggerInput() {
            this.$refs.fileInput.click();
        },
        handleFiles(e) {
            const files = e.target.files;
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                const reader = new FileReader();
                reader.onload = (event) => {
                    const fileData = {
                        file: file,
                        preview: file.type.startsWith('image/') ? event.target.result : null,
                        name: file.name
                    };
                    if (!this.form.gallery || !Array.isArray(this.form.gallery)) {
                        this.form.gallery = [];
                    }
                    this.form.gallery.push(fileData);
                    this.files.push(fileData);
                    this.$emit('update-form', this.form);
                };
                reader.readAsDataURL(file);
            }
        },
        handleDrop(event) {
            const dataTransfer = event.dataTransfer;
            if (dataTransfer.items) {
                const items = Array.from(dataTransfer.items);
                items.forEach(item => {
                    if (item.kind === 'file' && item.type.startsWith('image/')) {
                        const file = item.getAsFile();
                        this.addFile(file);
                    }
                });
            }
        },
        addFile(file) {
            const reader = new FileReader();
            reader.onload = (event) => {
                const fileData = {
                    file: file,
                    preview: file.type.startsWith('image/') ? event.target.result : null,
                    name: file.name
                };
                this.files.push(fileData);
                if (!this.form.gallery || !Array.isArray(this.form.gallery)) {
                    this.form.gallery = [];
                }
                this.form.gallery.push(fileData);
                this.$emit('update-form', this.form);
            };
            reader.readAsDataURL(file);
        },
        removeFile(index) {
            this.files.splice(index, 1);
            if (this.form.gallery && Array.isArray(this.form.gallery)) {
                this.form.gallery.splice(index, 1);
            }
            this.$emit('update-form', this.form);
        },
        moveToFront(index) {
            if (index > 0) {
                const file = this.files.splice(index, 1)[0];
                this.files.unshift(file);
                if (this.form.gallery) {
                    this.form.gallery = [...this.files];
                }
                this.$emit('update-form', this.form);
            }
        },

        // New methods for drag reordering
        onDragStart(index) {
            this.dragIndex = index;
        },
        onDrop(dropIndex) {
            if (this.dragIndex === null) return;

            const draggedItem = this.files[this.dragIndex];
            this.files.splice(this.dragIndex, 1);
            this.files.splice(dropIndex, 0, draggedItem);

            if (this.form.gallery) {
                this.form.gallery = [...this.files];
            }

            this.dragIndex = null;
            this.$emit('update-form', this.form);
        },

        saveProjectDetails() {
            if (this.isSavingProjectDetails) return;
            this.isSavingProjectDetails = true;

            const projectData = new FormData();
            if (this.form.id) projectData.append('id', this.form.id);

            projectData.append('project_name', this.form.project_name || '');
            projectData.append('project_description', this.form.project_description || '');
            projectData.append('project_link', this.form.project_link || '');
            projectData.append('city', this.form.city || '');
            projectData.append('address', this.form.address || '');
            projectData.append('total_floors', this.form.total_floors || '');
            projectData.append('location', this.form.location || '');
            projectData.append('delivery_date', this.form.delivery_date || '');
            projectData.append('asset_status', 'incomplete');

            if (this.form.investor_ids && this.form.investor_ids.length) {
                projectData.append('investor_ids', this.form.investor_ids);
            }

            if (this.files.length > 0) {
                this.files.forEach((file, index) => {
                    if (file.file) {
                        projectData.append(`gallery[${index}]`, file.file);
                    } else if (file.image) {
                        projectData.append(`gallery[${index}]`, file.image);
                    }
                });
            }

            axios.post('/assets/save-project-details', projectData)
                .then(response => {
                    this.$notify({
                        title: 'Success',
                        message: 'Project details saved successfully',
                        type: 'success'
                    });

                    if (response.data.data && response.data.data.id && !this.form.id) {
                        window.location.href = `/assets/edit/${response.data.data.id}`;
                    } else {
                        this.isSavingProjectDetails = false;
                    }
                })
                .catch(error => {
                    this.isSavingProjectDetails = false;
                    responseParse(error.response);
                });
        }
    }
}
</script>

<style scoped>
.upload-container {
    margin: 20px;
    padding: 20px;
    border: 1px solid #ccc;
    border-radius: 5px;
}
.drop-area {
    padding: 20px;
    border: 2px dashed #ccc;
    text-align: center;
    cursor: pointer;
}
.drop-area:hover {
    background-color: #f9f9f9;
}
.preview {
    display: flex;
    flex-wrap: wrap;
    margin-top: 20px;
}
.thumbnail {
    margin-right: 10px;
    position: relative;
    display: inline-block;
    cursor: move;
}
.img-thumbnail {
    width: 100px;
    height: 100px;
    object-fit: cover;
}
.remove {
    position: absolute;
    top: 0;
    right: 0;
    background: red;
    color: white;
    cursor: pointer;
    padding: 2px 5px;
}
.move-to-front {
    position: absolute;
    bottom: 5px;
    right: 5px;
    background: rgba(0,0,0,0.5);
    color: white;
    padding: 2px 4px;
    border-radius: 3px;
    cursor: pointer;
}
</style>
