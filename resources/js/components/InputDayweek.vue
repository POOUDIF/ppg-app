<template>
  <div class="overflow-auto py-2">
    <b-button-group>
      <b-button
        v-for="(day, index) in days"
        :key="day.value"
        size="sm"
        :variant="day.active ? 'primary' : 'secondary'"
        @click="toggleActiveBtn(index)"
        >{{ day.name }}</b-button
      >
    </b-button-group>
  </div>
</template>

<script>
export default {
  name: "InputDayweek",
  props: {
    value: {
      type: Array,
      default() {
        return [1, 2, 3];
      },
    },
  },
  data: () => {
    return {
      days: [
        {
          name: "Monday",
          value: 1,
          active: false,
        },
        {
          name: "Tuesday",
          value: 2,
          active: false,
        },
        {
          name: "Wednesday",
          value: 3,
          active: false,
        },
        {
          name: "Thrusday",
          value: 4,
          active: false,
        },
        {
          name: "Friday",
          value: 5,
          active: false,
        },
        {
          name: "Saturday",
          value: 6,
          active: false,
        },
        {
          name: "Sunday",
          value: 0,
          active: false,
        },
      ],
    };
  },
  watch: {
    value: function (newVal) {
      this.days.map(
        (day) => (day.active = _.includes(newVal, day.value) || false)
      );
    },
  },
  mounted() {
    this.days.map(
      (day) => (day.active = _.includes(this.value, day.value) || false)
    );
  },
  methods: {
    toggleActiveBtn(index) {
      this.days[index].active = !this.days[index].active;
      const daysVal = _.map(
        _.filter(this.days, (day) => day.active),
        (day) => day.value
      );
      this.$emit("input", daysVal);
    },
  },
};
</script>

<style>
</style>