<template>
  <div>
    <b-row align-v="center" align-h="center">
      <b-col class="text-center">
        <employee-level
          :isAdmin="false"
          :id_employee="this.$attrs.userinfo.employee.id"
          :can-update="can.update_level"
        />
      </b-col>
    </b-row>
  </div>
</template>

<script>
import EmployeeLevel from "@/components/EmployeeLevel";
export default {
  components: {
    EmployeeLevel,
  },
  props: ["can"],
};
</script>

<style>
</style>