<template>
  <div>
    <EmployeeDepedent
      :id_employee="form.id"
      :canCreate="can.create_depedent"
      :canAction="can.action_depedent"
      :isAdmin="false"
    />
    <EmergencyContact
      :id_employee="form.id"
      :canCreate="can.create_emergency"
      :canAction="can.action_emergency"
      :isAdmin="false"
    />
    <EmployeeEducation
      :id_employee="form.id"
      :canCreate="can.create_education"
      :canAction="can.action_education"
      :isAdmin="false"
    />
    <WorkExperience
      :id_employee="form.id"
      :canCreate="can.create_experience"
      :canAction="can.action_experience"
      :isAdmin="false"
    />
    <EmployeeAchievement
      :id_employee="form.id"
      :isAdmin="false"
      :canCreate="can.create_achievement"
      :canAction="can.action_achievement"
    />
    <EmployeeTraining
      :id_employee="form.id"
      :isAdmin="false"
      :canCreate="can.create_training"
      :canAction="can.action_training"
    />
  </div>
</template>

<script>
import EmergencyContact from "@/components/EmployeeEmergencyContact";
import EmployeeEducation from "@/components/EmployeeEducation";
import WorkExperience from "@/components/EmployeeWorkExperience";
import EmployeeAchievement from "@/components/EmployeeAchievement";
import EmployeeDepedent from "@/components/EmployeeDepedent";
import EmployeeTraining from "@/components/EmployeeTraining.vue";

export default {
  data() {
    return {
      formEmployee: {},
    };
  },
  components: {
    EmergencyContact,
    EmployeeEducation,
    WorkExperience,
    EmployeeAchievement,
    EmployeeDepedent,
    EmployeeTraining,
  },
  props: ["errors", "can"],
  beforeMount() {
    this.form = { ...this.$attrs.userinfo.employee };
  },
};
</script>

<style>
</style>