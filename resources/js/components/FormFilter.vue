<template>
  <b-col>
    <div>
      <b-button
        variant="outline-primary"
        size="sm"
        :class="visible ? 'mb-2' : 'collapsed mb-1'"
        :aria-expanded="visible ? 'true' : 'false'"
        aria-controls="collapse-filter"
        @click="visible = !visible"
        block
      >
        Filter By {{ type == "branch" ? "Branch" : "Department" }}
        <i
          class="fa"
          :class="visible ? 'fa-angle-down' : 'fa-angle-right'"
          aria-hidden="true"
        ></i>
      </b-button>
    </div>
    <b-collapse id="collapse-filter" v-model="visible">
      <!-- <b-card> -->
      <b-form-group
        class="bg-white border rounded py-2"
        label=""
        v-slot="{ ariaDescribedby }"
      >
        <div style="height: 200px" class="ml-3 mr-1 overflow-auto">
          <b-form-checkbox
            v-for="option in dataFilters"
            v-model="selectedFilters"
            :key="option.id"
            :value="option.id"
            :aria-describedby="ariaDescribedby"
            @change="changeChecked"
            :unchecked-value="null"
            name="flavour-3a"
            class="my-1"
          >
            {{ type == "branch" ? option.branch_name : option.department_name }}
          </b-form-checkbox>
        </div>
      </b-form-group>
      <!-- </b-card> -->
    </b-collapse>
  </b-col>
</template>
<script>
export default {
  props: ["dataFilters", "value", "type"],
  data() {
    return {
      visible: true,
      selectedFilters: null,
    };
  },
  mounted() {
    this.selectedFilters = this.value;
    this.visible = !this.isMobileDevice();
  },
  methods: {
    changeChecked: function () {
      this.$emit(
        this.type == "branch" ? "changeBranch" : "changeDepartment",
        this.selectedFilters
      );
    },
  },
};
</script>
