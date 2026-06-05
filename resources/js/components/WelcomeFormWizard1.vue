<template>
  <div class="my-4">
    <h4>Personal Information</h4>
    <hr />

    <b-col col md="auto">
      <b-form-group
        id="input-group-title"
        label="First Name"
        label-for="input-title"
        :invalid-feedback="errors.firstname ? errors.firstname[0] : ''"
        :state="errors.firstname ? false : null"
      >
        <b-form-input
          id="input-title"
          type="text"
          name="firstname"
          v-model="form.firstname"
          placeholder="First Name"
          @change="actionOnChange"
          :state="errors.firstname ? false : null"
          trim
        ></b-form-input>
      </b-form-group>
      <b-form-group
        id="input-group-title"
        label="Last Name"
        label-for="input-title"
        :invalid-feedback="errors.lastname ? errors.lastname[0] : ''"
        :state="errors.lastname ? false : null"
      >
        <b-form-input
          id="input-title"
          type="text"
          name="lastname"
          v-model="form.lastname"
          placeholder="Last Name"
          @change="actionOnChange"
          :state="errors.lastname ? false : null"
          trim
        ></b-form-input>
      </b-form-group>
      <!-- <b-form-group
        id="input-group-title"
        label="Title"
        label-for="input-title"
        :invalid-feedback="errors.id_title ? errors.id_title[0] : ''"
        :state="errors.id_title ? false : null"
      >
        <v-select
          label="name"
          placeholder="-- Select Title --"
          :options="dataTitle"
          v-model="form.id_title"
          :reduce="(title) => title.id"
          :required="!form.id_title"
        ></v-select>
      </b-form-group> -->
      <b-form-group
        id="input-group-gender"
        label="Gender"
        label-for="input-gender"
        :invalid-feedback="errors.gender ? errors.gender[0] : ''"
        :state="errors.gender ? false : null"
      >
        <b-form-select
          v-model="form.gender"
          :options="optGender"
          @change="actionOnChange"
          :state="errors.gender ? false : null"
        ></b-form-select>
      </b-form-group>
      <b-form-group
        id="input-group-title"
        label="NIK"
        label-for="input-title"
        :invalid-feedback="errors.nik ? errors.nik[0] : ''"
        :state="errors.nik ? false : null"
      >
        <b-form-input
          id="input-title"
          type="text"
          name="nik"
          v-model="form.nik"
          placeholder="NIK"
          @change="actionOnChange"
          :state="errors.nik ? false : null"
          trim
        ></b-form-input>
      </b-form-group>
      <b-form-group
        id="input-group-title"
        label="Branch Office"
        label-for="input-title"
        :invalid-feedback="errors.id_branch ? errors.id_branch[0] : ''"
        :state="errors.id_branch ? false : null"
      >
        <v-select
          label="name"
          @change="actionOnChange"
          placeholder="-- Select Branch Office --"
          :options="dataBranch"
          v-model="form.id_branch"
          :reduce="(branch) => branch.id"
          :required="!form.id_branch"
        ></v-select>
      </b-form-group>
      <b-form-group
        id="input-group-title"
        label="Address"
        label-for="input-title"
        :invalid-feedback="errors.address ? errors.address[0] : ''"
        :state="errors.address ? false : null"
      >
        <b-form-textarea
          id="address"
          @change="actionOnChange"
          v-model="form.address"
          placeholder="Enter address"
          rows="3"
          max-rows="6"
        ></b-form-textarea>
      </b-form-group>
      <b-form-group
        id="input-group-title"
        label="Address 2"
        label-for="input-title"
        :invalid-feedback="errors.address_two ? errors.address_two[0] : ''"
        :state="errors.address_two ? false : null"
      >
        <b-form-textarea
          id="address_two"
          @change="actionOnChange"
          v-model="form.address_two"
          placeholder="Enter address 2"
          rows="3"
          max-rows="6"
        ></b-form-textarea>
      </b-form-group>
      <b-form-group
        id="input-group-title"
        label="Email Address:"
        label-for="input-title"
        :invalid-feedback="errors.email ? errors.email[0] : ''"
        :state="errors.email ? false : null"
      >
        <b-form-input
          id="input-title"
          @change="actionOnChange"
          type="email"
          name="email"
          v-model="form.email"
          placeholder="Email Address"
          :state="errors.email ? false : null"
          trim
        ></b-form-input>
      </b-form-group>
      <b-form-group
        id="input-group-title"
        label="Email Address 2 (Optional)"
        label-for="input-title"
        :invalid-feedback="errors.email2 ? errors.email2[0] : ''"
        :state="errors.email2 ? false : null"
      >
        <b-form-input
          id="input-title"
          @change="actionOnChange"
          type="email"
          name="email2"
          v-model="form.email2"
          placeholder="Email Address 2"
          :state="errors.email2 ? false : null"
          trim
        ></b-form-input>
      </b-form-group>
      <b-form-group
        id="input-group-title"
        label="Mobile Phone"
        label-for="input-title"
        :invalid-feedback="errors.mobile ? errors.mobile[0] : ''"
        :state="errors.mobile ? false : null"
      >
        <b-form-input
          id="input-title"
          @change="actionOnChange"
          type="tel"
          name="mobile"
          placeholder="Mobile Phone"
          v-model="form.mobile"
          :state="errors.mobile ? false : null"
          trim
        ></b-form-input>
      </b-form-group>
      <b-form-group
        id="input-group-title"
        label="Telephone"
        label-for="input-title"
        :invalid-feedback="errors.phone ? errors.phone[0] : ''"
        :state="errors.phone ? false : null"
      >
        <b-form-input
          id="input-title"
          @change="actionOnChange"
          type="tel"
          name="telp"
          v-model="form.phone"
          placeholder="Telephone"
          :state="errors.phone ? false : null"
          trim
        ></b-form-input>
      </b-form-group>
      <b-form-group
        id="input-group-title"
        label="Telephone 2 (Optional)"
        label-for="input-title"
        :invalid-feedback="errors.phone_two ? errors.phone_two[0] : ''"
        :state="errors.phone_two ? false : null"
      >
        <b-form-input
          id="input-title"
          @change="actionOnChange"
          type="tel"
          name="telp"
          v-model="form.phone_two"
          placeholder="Telephone 2"
          :state="errors.phone_two ? false : null"
          trim
        ></b-form-input>
      </b-form-group>
      <b-form-group
        id="input-group-title"
        label="Hire Date"
        aria-readonly="true"
        label-for="input-title"
        :invalid-feedback="errors.hired_at ? errors.hired_at[0] : ''"
        :state="errors.hired_at ? false : null"
      >
        <b-form-datepicker
          readonly
          id="example-datepicker"
          v-model="form.hired_at"
          placeholder="Hire Date"
          :date-format-options="{
            year: 'numeric',
            month: 'numeric',
            day: 'numeric',
          }"
          locale="id"
          :state="errors.hired_at ? false : null"
          class="mb-2"
        ></b-form-datepicker>
      </b-form-group>
    </b-col>
  </div>
</template>

<script>
export default {
  props: ["errors", "_token"],
  data() {
    return {
      form: {},
      busy: false,
      url_data_branch: "ref.branch",
      url_data_title: "ref.title",
      url_employee_update: "profile.employee.update",
      dataBranch: [],
      dataTitle: [],
      optGender: [
        {
          value: "L",
          text: "Male",
        },
        {
          value: "P",
          text: "Female",
        },
      ],
    };
  },
  beforeMount() {
    this.form = { ...this.$attrs.userinfo.employee };
  },

  created() {
    this.submit = _.debounce(this.submit, 500);
  },

  mounted() {
    this.getData();
  },
  methods: {
    submit() {
      this.busy = true;
      this.$emit("submit", true);
      axios
        .put(this.route(this.url_employee_update, this.form.id), this.form)
        .then(() => {
          this.busy = false;
          this.$emit("submit", false);
        })
        .catch((error) => {
          if (error.response) {
            this.errors = { ...error.response.data.errors };
            this.busy = false;
            this.$emit("submit", false);
          }
        });
    },

    actionOnChange() {
      this.submit();
      // if (!this.busy) {
      //   this.$_.debounce(this.submit(), 2000);
      // }
    },

    getData() {
      Promise.all([this.getDataBranch(), this.getDataTitle()]).then(
        (results) => {
          this.dataBranch = results[0].data.data;
          this.dataTitle = results[1].data.data;
        }
      );
    },
    getDataBranch: async function () {
      return axios.get(route(this.url_data_branch));
    },
    getDataTitle: async function () {
      return axios.get(route(this.url_data_title));
    },
  },
};
</script>