<template>
  <b-modal
    id="modal-camera-presence"
    ok-title="Add"
    @hidden="resetModalCamera"
    hide-footer
    no-close-on-backdrop
    class="h-100"
  >
    <b-overlay
      :show="isModalFormBusy"
      opacity="0.6"
      spinner-small
      spinner-variant="primary"
    >
      <b-card-body class="p-0">
        <b-col col md="auto">
          <b-alert show variant="warning" v-if="type != 'agenda'"
            ><i class="fa fa-triangle-exclamation"></i> Mohon untuk menampilkan
            wajah Anda di kamera untuk absensi. Ini penting untuk memastikan
            kehadiran yang akurat. Terima kasih!</b-alert
          >
          <b-alert v-else show variant="warning"
            ><i class="fa fa-triangle-exclamation"></i> Mohon untuk menampilkan
            wajah beserta kegiatan Anda di kamera. Ini penting untuk memastikan
            kehadiran yang akurat. Terima kasih!</b-alert
          >
          <!-- Peringatan foto wajib untuk HOPES: tampil saat check-out dan PPK terisi -->
          <b-alert
            v-if="isCheckOutAgenda && itemAgendaEmp.ppk"
            show
            variant="info"
            class="mt-2"
          >
            <i class="fa fa-info-circle"></i>
            <strong>Foto wajib diambil</strong> karena agenda ini terkait dengan
            PPK <strong>{{ itemAgendaEmp.ppk }}</strong>. Foto check-out akan
            dikirimkan ke sistem HOPES sebagai bukti kunjungan.
          </b-alert>
          <b-form-group
            label="Description"
            label-for="input-title"
            :invalid-feedback="
              errorsModalCheckoutAgenda.description
                ? errorsModalCheckoutAgenda.description[0]
                : ''
            "
            :state="errorsModalCheckoutAgenda.description ? false : null"
            v-if="type == 'agenda' && isCheckOutAgenda"
          >
            <b-form-textarea
              id="input-title"
              type="text"
              name="description"
              v-model="form.description"
              placeholder="Wajib mengisi deskripsi sebelum check out"
              rows="3"
              max-rows="6"
              trim
              :state="errorsModalCheckoutAgenda.description ? false : null"
            ></b-form-textarea>
          </b-form-group>
          <web-cam
            v-show="!img"
            ref="webcam"
            class="video-fluid"
            :device-id="deviceId"
            width="100%"
            @started="onStarted"
            @stopped="onStopped"
            @error="onError"
            @cameras="onCameras"
            @camera-change="onCameraChange"
          />
          <figure v-if="img" class="figure">
            <img :src="img" class="figure-img mb-0 img-fluid rounded" />
            <div class="figure-retake position-absolute d-block">
              <a href="#" @click.prevent="retakeCam">
                <i class="fa-solid fa-xl fa-camera-rotate"></i>
              </a>
            </div>
          </figure>
          <b-form-select v-model="camera" class="mb-2">
            <b-form-select-option
              v-for="device in devices"
              :key="device.deviceId"
              :value="device.deviceId"
              >{{ device.label }}</b-form-select-option
            >
          </b-form-select>
          <b-button block variant="primary" @click="onCapture" v-if="!img">
            <i class="fas fa-camera"></i>
          </b-button>
          <b-button block variant="primary" @click="onCheck" v-else :disabled="isModalFormBusy">
            <i class="fas fa-check"></i>
          </b-button>
        </b-col>
      </b-card-body>
    </b-overlay>
  </b-modal>
</template>
<script>
import { WebCam } from "vue-web-cam";

export default {
  components: {
    WebCam,
  },
  props: {
    type: {
      type: String,
      default: "presence",
    },
    itemAgendaEmp: {
      type: Object,
      default() {
        return {};
      },
    },
    errorsModalCheckoutAgenda: {
      type: Object,
      default() {
        return {};
      },
    },
  },
  data() {
    return {
      img: null,
      camera: null,
      deviceId: null,
      devices: [],
      isModalFormBusy: false,
      form: {},
      isCheckOutAgenda: false,
    };
  },
  computed: {
    device() {
      return _.find(this.devices, (n) => n.deviceId == this.deviceId);
    },
  },
  watch: {
    camera: function (id) {
      this.deviceId = id;
    },
    devices: function () {
      // Once we have a list select the first one
      let first = _.head(this.devices);
      if (first) {
        this.camera = first.deviceId;
        this.deviceId = first.deviceId;
      }
    },
  },
  methods: {
    resetModalCamera() {
      this.img = null;
      this.camera = null;
      this.deviceId = null;
      this.devices = [];
      this.isModalFormBusy = false;
    },
    retakeCam() {
      this.img = null;
      this.onStart();
    },
    onCapture() {
      this.img = this.$refs.webcam.capture();
    },
    onStarted(stream) {
      console.log("On Started Event", stream);
      this.isCheckOutAgenda = this.itemAgendaEmp.time_in != null;
    },
    onStopped(stream) {
      console.log("On Stopped Event", stream);
    },
    onStop() {
      this.$refs.webcam.stop();
    },
    onStart() {
      this.$refs.webcam.start();
    },
    onError(error) {
      console.log("On Error Event", error);
    },
    onCameras(cameras) {
      this.devices = cameras;
      console.log("On Cameras Event", cameras);
    },
    onCameraChange(deviceId) {
      this.deviceId = deviceId;
      this.camera = deviceId;
      console.log("On Camera Change Event", deviceId);
    },
    onCheck() {
      if (this.isModalFormBusy) return; // guard double-click
      this.isModalFormBusy = true;
      if (this.type == "agenda") {
        this.$emit("onCheckSelfie", this.img, this.itemAgendaEmp, this.form);
      } else {
        this.$emit("onCheckSelfie", this.img);
      }
      this.$bvModal.hide("modal-camera-presence");
    },
  },
};
</script>

<style scoped>
.figure .figure-retake {
  right: 20px;
  top: 10px;
}
.video-fluid {
  max-width: 100%;
  width: auto;
  height: auto;
}
</style>
