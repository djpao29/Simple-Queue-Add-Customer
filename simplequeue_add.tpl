{include file="sections/header.tpl"}

<form class="form-horizontal" method="post" role="form" action="{$_url}plugin/simplequeue_add/add">
  <div class="row">
    <div class="col-md-6">
      <div class="panel panel-primary panel-hovered panel-stacked mb30">
        <div class="panel-heading">Add Customer (Simple Queue)</div>

        <div class="panel-body">

          <div class="form-group">
            <label class="col-md-3 control-label">{Lang::T('Username')}</label>
            <div class="col-md-9">
              <input type="text" class="form-control" name="username" required placeholder="{Lang::T('Username')}">
            </div>
          </div>

          <div class="form-group">
            <label class="col-md-3 control-label">{Lang::T('Full Name')}</label>
            <div class="col-md-9">
              <input type="text" class="form-control" name="fullname" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-md-3 control-label">{Lang::T('Email')}</label>
            <div class="col-md-9">
              <input type="email" class="form-control" name="email">
            </div>
          </div>

          <div class="form-group">
            <label class="col-md-3 control-label">{Lang::T('Phone Number')}</label>
            <div class="col-md-9">
              <input type="text" class="form-control" name="phonenumber" placeholder="{Lang::T('Phone Number')}">
            </div>
          </div>

          <div class="form-group">
            <label class="col-md-3 control-label">{Lang::T('Password')}</label>
            <div class="col-md-9">
              <input type="password" class="form-control" autocomplete="off" required name="password"
                     value="{rand(000000,999999)}" onmouseleave="this.type='password'" onmouseenter="this.type='text'">
            </div>
          </div>

          <div class="form-group">
            <label class="col-md-3 control-label">{Lang::T('Address')}</label>
            <div class="col-md-9">
              <textarea name="address" class="form-control"></textarea>
            </div>
          </div>

          <div class="form-group">
            <label class="col-md-3 control-label">{Lang::T('Select Package')}</label>
            <div class="col-md-9">
              <select class="form-control select2" name="ppln" style="width:100%" data-placeholder="{Lang::T('Select Package')}...">
                {foreach $plans as $plan}
                  <option value="{$plan['id']}">{$plan['name_plan']} &bull; {Lang::moneyFormat($plan['price'])}{if $plan['routers']} &bull; {$plan['routers']}{/if}</option>
                {/foreach}
              </select>
            </div>
          </div>

          <hr>
          <h4>MikroTik Simple Queue</h4>

          <div class="form-group">
            <label class="col-md-3 control-label">Client IP</label>
            <div class="col-md-9">
              <input type="text" class="form-control" name="sq_ip" placeholder="192.168.88.10" required>
              <span class="help-block">Se usará como target /32.</span>
            </div>
          </div>

          <div class="form-group">
            <label class="col-md-3 control-label">Rate Limit (max-limit)</label>
            <div class="col-md-9">
              <input type="text" class="form-control" name="sq_rate" placeholder="20M/20M" required>
            </div>
          </div>

          <div class="form-group">
            <label class="col-md-3 control-label">Queue Name (optional)</label>
            <div class="col-md-9">
              <input type="text" class="form-control" name="sq_name" placeholder="Use username if empty">
            </div>
          </div>

          <input type="text" name="service_type" value="simplequeue" hidden>
        </div>

        <center style="padding: 15px;">
          <button class="btn btn-primary" onclick="return ask(this, 'Continue the process of adding Customer Data?')" type="submit">
            {Lang::T('Create Account')}
          </button>
          <br><a href="{$_url}customers" class="btn btn-link">{Lang::T('Cancel')}</a>
        </center>

      </div>
    </div>
  </div>
</form>

{include file="sections/footer.tpl"}
