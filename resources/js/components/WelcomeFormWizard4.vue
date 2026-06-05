<template>
  <div>
    <b-col>
      <upload-image
        :_token="_token"
        :url="url_upload_profile"
        :canAction="can.action_upload"
        :photourl="
          $attrs.userinfo.config ? $attrs.userinfo.config.photo_url : null
        "
      />
    </b-col>
  </div>
</template>

<script>
import UploadImage from "@/components/UploadImage";
export default {
  props: ["_token", "can"],
  data() {
    return {
      url_upload_profile: "profile.photo-profile.upload",
    };
  },
  components: {
    UploadImage,
  },
};
</script>

<style>
</style>