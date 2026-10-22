
(function ($) {
  $(document).ready(function () {

    var url = new URL(window.location.href);
    var section = url.searchParams.get("section");
    let part = url.searchParams.get("part");
    let type = url.searchParams.get("type");

    setTimeout(function () {
      scrollTo(
        type && type == "editor" ? ".interface-navigable-region" : "html, body"
      );
    }, 50);

    const scrollTo = (element = "html, body") => {
      if (part) {
        $(element).animate(
          {
            scrollTop: $("#" + part).offset().top,
          },
          500
        );
      }

      if (section) {
        $("#nav-" + section + "-tab").click();
      }
    };


    $(document).on('click', "#_rsosesu_meta a.navigate-page-edit", function (e) {
      e.preventDefault();

      let section = $(e.target).data("section");

      $("button#nav-" + section + "-tab").click();
    });


  });
})(jQuery);
