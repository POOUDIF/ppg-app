<template>
  <b-row>
    <b-col>
      <b-form-group label-for="input-title">
        <b-overlay
          :show="busy"
          rounded
          opacity="0.6"
          spinner-small
          spinner-variant="primary"
        >
          <table v-if="!canUpdate" class="table table">
            <thead class="thead-dark">
              <tr>
                <th>NIK</th>
                <th>Name</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>{{ supervisor && supervisor.nik }}</td>
                <td>{{ supervisor && supervisor.fullname }}</td>
              </tr>
            </tbody>
          </table>
          <v-select
            v-else
            label="name"
            placeholder="-- Select Supervisor --"
            :options="dataEmployee"
            v-model="id_supervisor"
            :reduce="(employee) => employee.id"
            :required="!id_supervisor"
            @option:selected="selectedHandler"
          ></v-select>
        </b-overlay>
      </b-form-group>
    </b-col>
  </b-row>
</template>

<script>
export default {
  data() {
    return {
      busy: false,
      id_supervisor: null,
      supervisor: {},
      dataEmployee: [],
      url_get_employee: "ref.employee-select",
      url_update_supervisor: "profile.update-supervisor",
      url_get_supervisor: "employee.direction.supervisor",
    };
  },
  props: {
    id_employee: {
      type: Number,
      required: true,
    },
    isAdmin: {
      type: Boolean,
      default: true,
    },
    canUpdate: {
      type: Boolean,
      default: false,
    },
  },
  created() {
    this.url_get_supervisor = !this.isAdmin
      ? "profile.direction.supervisor"
      : "employee.direction.supervisor";
    this.url_update_supervisor = !this.isAdmin
      ? "profile.direction.store"
      : "employee.direction.store";
  },
  mounted() {
    this.busy = true;
    Promise.all([this.getEmployees(), this.getSupervisor()]).then((results) => {
      this.busy = false;
      this.dataEmployee = [
        { id: 0, name: "-- default --" },
        ...results[0].data.data,
      ];
      this.supervisor = results[1].data.data.supervisor;
      if (this.supervisor) this.id_supervisor = this.supervisor.id;
    });
  },
  methods: {
    selectedHandler(selected) {
      this.busy = true;
      let path = this.isAdmin
        ? route(this.url_update_supervisor, this.id_employee)
        : route(this.url_update_supervisor);
      axios
        .post(path, {
          id: selected.id,
        })
        .then((response) => {
          this.busy = false;
          this.pageFlashes.success = response.data.message;
          // if (this.isAdmin) {
          this.id_supervisor = selected.id;
          // } else {
          //   this.$page.userinfo.employee.supervisor.id = selected.id;
          // }
        });
    },

    getEmployees() {
      return axios.get(route(this.url_get_employee));
    },

    getSupervisor() {
      return axios.get(route(this.url_get_supervisor, this.id_employee));
    },
  },
};
</script>

<style>
</style>
