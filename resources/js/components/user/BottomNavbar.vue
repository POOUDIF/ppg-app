<template>
  <nav
    id="bottom-navbar"
    class="
      navbar
      border-top
      navbar-expand
      d-lg-none d-xl-none
      fixed-bottom
      bottom-navbar
    "
  >
    <!-- <ul class="navbar-nav nav-justified mx-auto w-100">
      <li class="nav-item">
        <inertia-link
          :href="route('dashboard')"
          class="nav-link"
          :class="{
            active: isRoute('dashboard') || isRoute('setting.*'),
          }"
        >
          <span class="icon-notif">
            <i class="bx bx-home-alt"></i>
          </span>
          <span class="title small d-block">Home</span>
        </inertia-link>
      </li>
      <li class="nav-item">
        <inertia-link
          :href="route('memo.draft.index')"
          class="nav-link"
          :class="{ active: isRoute('memo.draft.*') }"
        >
          <span class="icon-notif">
            <i class="bx bx-box"></i>
          </span>
          <span class="title small d-block">Draft</span>
        </inertia-link>
      </li>
      <li class="nav-item">
        <inertia-link
          :href="route('memo.create')"
          class="nav-link"
          :class="{ active: isRoute('memo.create') }"
        >
          <span class="icon-notif">
            <i class="bx bx-plus-circle"></i>
          </span>
          <span class="title small d-block">Create</span>
        </inertia-link>
      </li>
      <li class="nav-item">
        <div class="dropdown dropup">
          <a
            href="#"
            id="dropdownMenuButtonStatus"
            data-toggle="dropdown"
            class="nav-link nav-icon"
            :class="{
              active:
                isRoute('memo.statusmemo.*') ||
                isRoute('memo.statuspayment.*') ||
                isRoute('memo.statuspo.*') ||
                isRoute('memo.statustakeovermemobranch.*') ||
                isRoute('memo.statustakeoverpaymentbranch.*') ||
                isRoute('memo.confirmpayment.*'),
            }"
          >
            <span class="icon-notif">
              <i class="bx bx-info-square"></i>
              <b-badge
                v-if="notif.memo_branch || notif.confirmed_paymentmemo"
                pill
                variant="primary"
                class="notif-badge"
                >!</b-badge
              >
            </span>
            <span class="title small d-block">Status</span>
          </a>
          <div
            class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
            aria-labelledby="dropdownMenuButtonStatus"
          >
            <inertia-link
              class="dropdown-item"
              :class="{ active: isRoute('memo.statusmemo.*') }"
              :href="route('memo.statusmemo.index')"
              >Memo
            </inertia-link>
            <inertia-link
              class="dropdown-item"
              :class="{ active: isRoute('memo.statuspayment.*') }"
              :href="route('memo.statuspayment.index')"
              >Payment
            </inertia-link>
            <inertia-link
              class="dropdown-item"
              :class="{ active: isRoute('memo.statuspo.*') }"
              :href="route('memo.statuspo.index')"
              >PO
            </inertia-link>

            <inertia-link
              v-if="isOvertakeMemo"
              class="dropdown-item"
              :class="{
                active: isRoute('memo.statustakeovermemobranch.*'),
              }"
              :href="route('memo.statustakeovermemobranch.index')"
              >Memo Branch
              <b-badge
                v-if="notif.memo_branch"
                pill
                variant="primary"
                class="notif-badge"
                >!</b-badge
              >
            </inertia-link>
            <inertia-link
              v-if="isOvertakeMemo"
              class="dropdown-item"
              :class="{
                active: isRoute('memo.statustakeoverpaymentbranch.*'),
              }"
              :href="route('memo.statustakeoverpaymentbranch.index')"
              >Payment Branch
            </inertia-link>

            <inertia-link
              v-if="isConfirmedPayment"
              class="dropdown-item"
              :class="{
                active: isRoute('memo.confirmpayment.*'),
              }"
              :href="route('memo.confirmpayment.index')"
              >Confirm Payment
              <b-badge
                v-if="notif.confirmed_paymentmemo"
                pill
                variant="primary"
                class="notif-badge"
                >!</b-badge
              >
            </inertia-link>
          </div>
        </div>
      </li>
      <li class="nav-item">
        <div class="dropdown dropup">
          <a
            href="#"
            id="dropdownMenuButtonApproval"
            data-toggle="dropdown"
            class="nav-link nav-icon"
            :class="{
              active:
                isRoute('memo.approval.memo.*') ||
                isRoute('memo.approval.payment.*') ||
                isRoute('memo.approval.po.*'),
            }"
          >
            <span class="icon-notif">
              <i class="bx bx-list-check"></i>
              <b-badge
                v-if="
                  notif.approval_memo ||
                  notif.approval_memo_payment ||
                  notif.approval_memo_po
                "
                pill
                variant="primary"
                class="notif-badge"
                >!</b-badge
              >
            </span>
            <span class="title small d-block">Approval</span>
          </a>
          <div
            class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
            aria-labelledby="dropdownMenuButtonApproval"
          >
            <inertia-link
              class="dropdown-item"
              :class="{ active: isRoute('memo.approval.memo.*') }"
              :href="route('memo.approval.memo.index')"
              >Memo
              <b-badge
                v-if="notif.approval_memo"
                pill
                variant="primary"
                class="notif-badge"
                >!</b-badge
              ></inertia-link
            >
            <inertia-link
              class="dropdown-item"
              :class="{ active: isRoute('memo.approval.payment.*') }"
              :href="route('memo.approval.payment.index')"
              >Payment
              <b-badge
                v-if="notif.approval_memo_payment"
                pill
                variant="primary"
                class="notif-badge"
                >!</b-badge
              >
            </inertia-link>
            <inertia-link
              class="dropdown-item"
              :class="{ active: isRoute('memo.approval.po.*') }"
              :href="route('memo.approval.po.index')"
              >PO
              <b-badge
                v-if="notif.approval_memo_po"
                pill
                variant="primary"
                class="notif-badge"
                >!</b-badge
              >
            </inertia-link>
          </div>
        </div>
      </li>
    </ul> -->
  </nav>
</template>
<script>
export default {
  data() {
    return {
      isOvertakeMemo: false,
      isConfirmedPayment: false,
      prevScrollpos: 0,
    };
  },
  beforeMount() {
    let userinfo = this.$inertia.page.props.userinfo;
    // let position = userinfo.employee.position_now.position.position_name;
    let isovertakeMemo = userinfo.employee.overtake;
    let isConfirmedPayment = userinfo.employee.confirmed_payment;
    this.isOvertakeMemo = isovertakeMemo;
    this.isConfirmedPayment = isConfirmedPayment;
  },
  mounted() {
    this.prevScrollpos = 0;
    this.actionHideShowNav();
  },
  methods: {
    actionHideShowNav() {
      this.prevScrollpos = window.pageYOffset;
      window.onscroll = function () {
        let currentScrollPos = window.pageYOffset;
        if (this.prevScrollpos > currentScrollPos) {
          $("#bottom-navbar").slideDown(100);
        } else {
          $("#bottom-navbar").slideUp(100);
        }
        this.prevScrollpos = currentScrollPos;
      };
    },
  },
};
</script>

<style lang="scss" scoped>
$milkwhite: #fafafa !default;
$white: #fff !default;
$darkteal: #006e63 !default;
$teal: #009688 !default;
$gray-800: #5a5c69 !default;
$gray-900: #3a3b45 !default;
$black: #000 !default;

nav {
  border-radius: 20px 20px 0 0;
  padding: 0.9rem 0.5rem 0 0.5rem;
  ul.navbar-nav {
    li.nav-item {
      a:hover,
      a:hover.nav-link {
        color: $darkteal;
        span.title {
          // display: block !important;
        }
      }
      a.nav-link {
        padding: 0 !important;
        font-size: 24px;
        display: inline-grid;
        color: #3a3b45;
        z-index: 1;
        span.title {
          display: none !important;
          font-size: 10px;
        }
      }
      a.nav-link.active {
        color: $teal;
        transform: translateY(-10%);
        transition: transform 0.5s cubic-bezier(0.075, 0.82, 0.165, 1);
        font-size: 26px;
        > span.title {
          display: block !important;
        }
        span.notif-badge {
          display: block !important;
        }
      }

      .icon-notif {
        height: 28px;
        position: relative !important;
        margin-left: auto;
        margin-right: auto;
      }

      .dropdown {
        display: block;
        .dropdown-item > span.notif-badge {
          display: inline-block !important;
          font-size: 60%;
        }

        .dropdown-item.active > span.notif-badge {
          background-color: $white;
          color: #009688;
        }

        .icon-notif > span.notif-badge,
        a.nav-link.active > .icon-notif > span.notif-badge {
          position: absolute;
          top: -3px;
          right: -4px;
          display: block;
          font-size: 35%;
        }
      }
    }
  }
  .navbar-nav .show > .nav-link,
  .navbar-nav .active > .nav-link,
  .navbar-nav .nav-link.show,
  .navbar-nav .nav-link.active {
    color: $teal;
  }
}

.bottom-navbar {
  background: $white;
}
</style>