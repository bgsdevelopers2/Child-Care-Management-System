<h1>Our Services/Programs</h1>
<hr class="border-navy bg-navy">
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="input-group mb-2">
                <input type="search" id="search" class="form-control form-control-border" placeholder="Search Program here...">
                <div class="input-group-append">
                    <button type="button" class="btn btn-sm border-0 border-bottom btn-default">
                        <i class="fa fa-search"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="list-group" id="package-list">
    <?php
        $packages = $conn->fetchAll('SELECT id, name, description FROM service_list WHERE status = ? ORDER BY name ASC, id ASC', [1]);
        foreach ($packages as $row):
    ?>
    <div class="text-decoration-none list-group-item rounded-0 package-item">
        <a class="d-flex w-100 text-navy" href="#package_<?= (int)$row['id'] ?>" data-toggle="collapse">
            <div class="col-11">
                <h3><b><?= e(ucwords((string)$row['name'])) ?></b></h3>
            </div>
            <div class="col-1 text-right">
                <i class="fa fa-plus collapse-icon"></i>
            </div>
        </a>
        <div class="collapse" id="package_<?= (int)$row['id'] ?>">
            <hr class="border-navy">
            <div class="mx-3"><?= sanitize_rich_html(html_entity_decode((string)$row['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (count($packages) < 1): ?>
        <center><span class="text-muted">No package Listed Yet.</span></center>
    <?php endif; ?>
        <div id="no_result" style="display:none"><center><span class="text-muted">No Program Listed Yet.</span></center></div>
    </div>
</div>
<script>
    $(function(){
        $('.collapse').on('show.bs.collapse', function () {
            $(this).parent().siblings().find('.collapse').collapse('hide')
            $(this).parent().siblings().find('.collapse-icon').removeClass('fa-plus fa-minus').addClass('fa-plus')
            $(this).parent().find('.collapse-icon').removeClass('fa-plus fa-minus').addClass('fa-minus')
        })
        $('.collapse').on('hidden.bs.collapse', function () {
            $(this).parent().find('.collapse-icon').removeClass('fa-plus fa-minus').addClass('fa-plus')
        })

        $('#search').on("input", function(){
            var _search = $(this).val().toLowerCase()
            $('#package-list .package-item').each(function(){
                var _txt = $(this).text().toLowerCase()
                $(this).toggle(_txt.includes(_search))
            })
            if($('#package-list .package-item:visible').length <= 0){
                $("#no_result").show('slow')
            }else{
                $("#no_result").hide('slow')
            }
        })
    })
</script>
