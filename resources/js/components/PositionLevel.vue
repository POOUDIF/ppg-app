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
          <table v-if="supervisor" class="table table">
            <thead class="thead-dark">
              <tr>
                <th>NIK</th>
                <th>{{ translations_emp.name }}</th>
                <th>{{ translations_emp.branch }}</th>
                <th>{{ translations_emp.position }}</th>
                <th>{{ translations_emp.direction }}</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>
                  {{ supervisor && supervisor.employee.nik }}
                </td>
                <td>
                  {{ supervisor && supervisor.employee.fullname }}
                </td>
                <td>
                  {{ supervisor && supervisor.branch.branch_name }}
                </td>
                <td>{{ supervisor && supervisor.position.position_name }}</td>
                <td>
                  <b-badge variant="primary">
                    {{
                      supervisor && supervisor.is_direct ? "Direct" : "Indirect"
                    }}
                  </b-badge>
                </td>
              </tr>
            </tbody>
          </table>
          <b-alert v-else :variant="busy ? 'info' : 'warning'" show>
            {{ busy ? "loading..." : translations_emp.empty_spv }}
          </b-alert>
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
      supervisor: null,
      translations_emp: this.$page.translations_emp,
      url_get_supervisor: null
    };
  },
  props: {
    id_employee: {
      type: Number,
      required: true
    },
    isAdmin: {
      type: Boolean,
      default: true
    }
  },
  created() {
    this.url_get_supervisor = !this.isAdmin
      ? "profile.direction.position-supervisor"
      : "employee.direction.position-supervisor";
  },
  mounted() {
    this.busy = true;
    Promise.all([this.getSupervisor()]).then(results => {
      this.busy = false;
      const supervisor = results[0].data;

      this.supervisor =
        Object.keys(supervisor).length === 0 ? null : supervisor;

      if (this.supervisor) this.id_supervisor = this.supervisor.id;
    });
  },
  methods: {
    getSupervisor() {
      return axios.get(route(this.url_get_supervisor, this.id_employee));
    }
  }
};
</script>

<style></style>
