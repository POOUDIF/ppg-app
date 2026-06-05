<template>
  <div>
    <li
      v-for="item in items"
      :key="item.id"
      class="nav-item"
      :class="{
        active: checkStatusRoutes(item) == true,
      }"
    >
      <div v-if="isArrayRoutes(item) == true">
        <a
          :class="{
            collapsed: checkStatusRoutes(item) == true,
            disabled: item.disabled == true,
          }"
          class="nav-link"
          href="#"
          data-toggle="collapse"
          :data-target="'#Page' + item.id"
          aria-expanded="false"
          :aria-controls="'Page' + item.id"
        >
          <i :class="item.icon"></i>
          <span>{{ item.title }}</span>
          <span style="font-size: 0.2rem" v-if="item.new">
            <b-badge variant="danger"><small>new</small></b-badge>
          </span>
          <span v-if="item.badge"
            ><i class="fa-solid fa-exclamation-circle"></i
          ></span>
        </a>
        <div
          v-if="isArrayRoutes(item) == true"
          :id="'Page' + item.id"
          :class="{ show: checkStatusRoutes(item) == true }"
          class="collapse"
          aria-labelledby="headingPage"
          data-parent="#accordionSidebar"
          style="z-index: 2"
        >
          <div class="bg-white py-2 collapse-inner rounded">
            <!-- <h6 class="collapse-header">Custom Utilities:</h6> -->
            <inertia-link
              v-for="(itemChild, index) in item.child"
              :key="index"
              :class="{
                active: isRoute(itemChild.link),
              }"
              class="collapse-item"
              :href="route(itemChild.index)"
            >
              <span v-if="itemChild.badge">
                <span :class="!isRoute(itemChild.link) && 'font-weight-bold'">{{
                  itemChild.title
                }}</span>
                <span style="font-size: 0.2rem" v-if="item.new">
                  <b-badge variant="danger"><small>new</small></b-badge>
                </span>
                <span class="float-right"
                  ><i class="fa-solid fa-exclamation-circle"></i>
                </span>
              </span>
              <span v-else>{{ itemChild.title }} </span>
              <span v-if="itemChild.new">
                <b-badge variant="danger">new</b-badge>
              </span>
            </inertia-link>
          </div>
        </div>
      </div>
      <inertia-link
        v-else
        class="nav-link"
        :class="{ disabled: item.disabled == true }"
        :href="route(item.index)"
      >
        <i :class="item.icon"></i>
        <span>{{ item.title }}</span>
        <b-badge v-if="item.new" variant="danger" style="font-size: 75%"
          ><small>new</small></b-badge
        >
        <span v-if="item.badge" class="float-right"
          ><i class="fa-solid fa-exclamation-circle"></i
        ></span>
      </inertia-link>
    </li>
  </div>
</template>
<script>
export default {
  props: ["items"],
  methods: {
    isArrayRoutes(data) {
      if (typeof data.child !== "undefined" && Array.isArray(data.child)) {
        return true;
      }
      return false;
    },
    checkStatusRoutes(data) {
      if (typeof data.child !== "undefined" && Array.isArray(data.child)) {
        for (let index = 0; index < data.child.length; index++) {
          if (this.route().current(data.child[index].link)) {
            return true;
          }
        }

        return false;
      } else {
        if (this.isRoute(data.link)) {
          return true;
        }
      }
    },
  },
};
</script>
