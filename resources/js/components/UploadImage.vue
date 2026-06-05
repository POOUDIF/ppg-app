<template>
  <div>
    <div class="col text-center">
      <my-upload
        field="profile"
        @crop-success="cropSuccess"
        @crop-upload-success="cropUploadSuccess"
        @crop-upload-fail="cropUploadFail"
        v-model="show"
        :url="route(url).template"
        :params="params"
        langType="en"
        noSquare
        noPreview
        img-format="jpg"
      ></my-upload>
      <b-overlay
        :show="busy"
        rounded
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <div class="card-profile-image mt-3">
          <b-img
            center
            thumbnail
            :src="imgDataUrl ? imgDataUrl : '/images/profile.png'"
            rounded="circle"
            class="my-4"
          ></b-img>
          <a @click="toggleShow" v-if="canAction"><span class="fa fa-edit fa-2x"></span></a>
        </div>
      </b-overlay>
      <!-- <b-button variant="outline-primary" @click="toggleShow"
        >set photo</b-button
      > -->
      <b-button
        v-if="imgDataUrl && canAction"
        variant="outline-secondary"
        @click="removeImage"
        >remove</b-button
      >
    </div>
  </div>
</template>

<script>
import myUpload from "vue-image-crop-upload/upload-2.vue";

export default {
  data() {
    return {
      show: false,
      busy: false,
      url_remove_profile: "profile.photo-profile.remove",
      params: {
        _token: this._token,
        id_employee : this.id_employee
      },
      headers: {
        // "X-CSRF-TOKEN": this._token,
      },
      imgDataUrl: "",
    };
  },
  props: ["_token", "url", "photourl","id_employee", "canAction"],
  components: {
    myUpload,
  },
  mounted() {
    if (this.photourl) {
      this.imgDataUrl = this.photourl;
    }
  },
  methods: {
    toggleShow() {
      this.show = !this.show;
    },
    /**
     * crop success
     *
     * [param] imgDataUrl
     * [param] field
     */
    cropSuccess(imgDataUrl, field) {
      console.log("-------- crop success --------");
      this.imgDataUrl = imgDataUrl;
    },
    /**
     * upload success
     *
     * [param] jsonData  server api return data, already json encode
     * [param] field
     */
    cropUploadSuccess(jsonData, field) {
      console.log("-------- upload success --------");
      console.log(jsonData);
      console.log("field: " + field);
    },
    /**
     * upload fail
     *
     * [param] status    server api return error status, like 500
     * [param] field
     */
    cropUploadFail(status, field) {
      console.log("-------- upload fail --------");
      console.log(status);
      console.log("field: " + field);
    },

    removeImage() {
      this.busy = true;
      if(this.$page.userinfo.roles == 'user') {
          axios.delete(route(this.url_remove_profile)).then((response) => {
            this.busy = false;
            this.imgDataUrl = null;
            // this.pageFlashes.success = response.data.message;
          });
      } else {
        axios.delete(route("employee.photo-profile.remove", this.params)).then((response) => {
            this.busy = false;
            this.imgDataUrl = null;
            // this.pageFlashes.success = response.data.message;
          });
      }
    },
  },
};
</script>
