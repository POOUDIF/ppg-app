<template>
  <div class="col-lg-12 mt-2" style="padding:0;">
    <b-form-group v-slot="{ ariaDescribedby }">
      <v-select
        placeholder="-- Select Year Period --"
        label="year"
        :options="dataYears"
        v-model="selectedYear"
        @option:selected="changeSelected"
        @input="changeSelected"
        :aria-describedby="ariaDescribedby"
      >
      </v-select>
    </b-form-group>
  </div>
</template>
<script>
export default {
  props: ["dataYears", "value"],
  data() {
    return {
      selectedYear: null,
    };
  },
  mounted() {
    this.selectedYear = this.value;
  },
  methods: {
    changeSelected: function () {
      this.$emit("change", this.selectedYear);
    },
  },
};
</script>
