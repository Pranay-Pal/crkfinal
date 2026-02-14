<div class="row">
	<div class="col-md-3">
        <?php include 'sidebar.php'; ?>
    </div>
    <div class="col-md-9">
			<div class="tabs-custom">
				<ul class="nav nav-tabs">
					<li class="active">
						<a href="#whatsapp_config" data-toggle="tab"><i class="fab fa-whatsapp"></i> <?=translate('whatsapp_config')?></a>
					</li>
					<li>
						<a href="<?=base_url('school_settings/whatsapp_template' . $url)?>"><i class="fas fa-sitemap"></i> <?=translate('whatsapp_triggers')?></a>
					</li>
				</ul>
				<div class="tab-content">
					<div class="tab-pane active" id="whatsapp_config">
                        <!-- Active Provider Form -->
						<section class="panel panel-custom">
							<div class="panel-heading panel-heading-custom">
								<h4 class="panel-title"><i class="fab fa-whatsapp"></i> WhatsApp Service Provider</h4>
							</div>
							<?php echo form_open('school_settings/whatsapp_active' . $url, array( 'class' => 'frm-submit-msg')); ?>
							<input type="hidden" name="branch_id" value="<?=$branch_id?>">
							<div class="panel-body panel-body-custom">
								<div class="row">
									<div class="col-md-offset-3 col-md-6 mb-sm">
										<label class="control-label"><?=translate('activated_whatsapp_gateway')?> <span class="required">*</span></label>
											<?php
                                                $active_provider = 'disabled';
                                                if (isset($config['twilio']['is_active']) && $config['twilio']['is_active']) $active_provider = 1;
                                                if (isset($config['meta']['is_active']) && $config['meta']['is_active']) $active_provider = 2;

												$arrayProvider = array(
													"disabled" 	=> translate('disabled'),
													"1" 		=> "Twilio",
													"2" 		=> "Meta Cloud API",
												);
												echo form_dropdown("whatsapp_service_provider", $arrayProvider, set_value('whatsapp_service_provider', $active_provider), "class='form-control'
												data-plugin-selectTwo data-width='100%' data-minimum-results-for-search='Infinity' ");
											?>
										<span class="error"></span>
									</div>
								</div>
							</div>
							<footer class="panel-footer panel-footer-custom">
								<div class="row">
									<div class="col-md-offset-3 col-md-2">
								        <button type="submit" class="btn btn-default btn-block" data-loading-text="<i class='fas fa-spinner fa-spin'></i> Processing">
								            <i class="fas fa-plus-circle"></i> <?=translate('save')?>
								        </button>
									</div>
								</div>
							</footer>
							<?php echo form_close();?>
						</section>

                        <div class="panel-group" id="accordion">
                            <!-- Twilio Section -->
							<div class="panel panel-accordion">
								<div class="panel-heading">
									<h4 class="panel-title">
										<a class="accordion-toggle" data-toggle="collapse" data-parent="#accordion" href="#twilio">Twilio Gateway</a>
									</h4>
								</div>
								<div id="twilio" class="accordion-body collapse <?=($active_provider == 1 ? 'in' : '')?>">
									<?php echo form_open('school_settings/whatsapp_save_twilio' . $url, array( 'class' => 'form-horizontal form-bordered frm-submit-msg')); ?>
									<div class="panel-body">
										<div class="form-group mt-md">
										  <label class="col-md-3 control-label"><?=translate('account_sid')?> <span class="required">*</span></label>
											<div class="col-md-6">
												<input type="text" class="form-control" name="twilio_sid" value="<?=isset($config['twilio']['field_one']) ? $config['twilio']['field_one'] : ''?>">
												<span class="error"></span>
											</div>
										</div>
										<div class="form-group">
											<label class="col-md-3 control-label"><?=translate('authentication_token')?> <span class="required">*</span></label>
											<div class="col-md-6">
												<input type="text" class="form-control" name="twilio_auth_token" value="<?=isset($config['twilio']['field_two']) ? $config['twilio']['field_two'] : ''?>">
												<span class="error"></span>
											</div>
										</div>
										<div class="form-group">
											<label class="col-md-3 control-label"><?=translate('sender_number')?> <span class="required">*</span></label>
											<div class="col-md-6 mb-md">
												<input type="text" class="form-control" name="sender_number" value="<?=isset($config['twilio']['field_three']) ? $config['twilio']['field_three'] : ''?>" placeholder="e.g. +14155238886">
												<span class="error"></span>
                                                <div class="text-muted mt-sm">Twilio WhatsApp sender number.</div>
											</div>
										</div>
									</div>
									<div class="panel-footer">
										<div class="row">
											<div class="col-md-offset-3 col-md-2">
												<button type="submit" class="btn btn-default btn-block" data-loading-text="<i class='fas fa-spinner fa-spin'></i> Processing">
													<i class="fas fa-plus-circle"></i> <?=translate('save')?>
												</button>
											</div>
										</div>
									</div>
									<?php echo form_close();?>
								</div>
							</div>

                            <!-- Meta WhatsApp Section -->
                            <div class="panel panel-accordion">
								<div class="panel-heading">
									<h4 class="panel-title">
										<a class="accordion-toggle" data-toggle="collapse" data-parent="#accordion" href="#meta">Meta Cloud API Gateway</a>
									</h4>
								</div>
								<div id="meta" class="accordion-body collapse <?=($active_provider == 2 ? 'in' : '')?>">
									<?php echo form_open('school_settings/whatsapp_save_meta' . $url, array( 'class' => 'form-horizontal form-bordered frm-submit-msg')); ?>
									<div class="panel-body">
										<div class="form-group mt-md">
										  <label class="col-md-3 control-label">Phone Number ID <span class="required">*</span></label>
											<div class="col-md-6">
												<input type="text" class="form-control" name="phone_number_id" value="<?=isset($config['meta']['field_one']) ? $config['meta']['field_one'] : ''?>">
												<span class="error"></span>
											</div>
										</div>
                                        <div class="form-group">
										  <label class="col-md-3 control-label">WhatsApp Business Account ID <span class="required">*</span></label>
											<div class="col-md-6">
												<input type="text" class="form-control" name="waba_id" value="<?=isset($config['meta']['field_two']) ? $config['meta']['field_two'] : ''?>">
												<span class="error"></span>
											</div>
										</div>
										<div class="form-group">
											<label class="col-md-3 control-label">Permanent Access Token <span class="required">*</span></label>
											<div class="col-md-6">
												<input type="text" class="form-control" name="meta_access_token" value="<?=isset($config['meta']['field_three']) ? $config['meta']['field_three'] : ''?>">
												<span class="error"></span>
											</div>
										</div>
										<div class="form-group">
											<label class="col-md-3 control-label"><?=translate('sender_number')?> <span class="required">*</span></label>
											<div class="col-md-6 mb-md">
												<input type="text" class="form-control" name="sender_number" value="<?=isset($config['meta']['field_four']) ? $config['meta']['field_four'] : ''?>" placeholder="e.g. 15550234567">
												<span class="error"></span>
                                                <div class="text-muted mt-sm">Registered WhatsApp number without '+' (e.g. 15550234567).</div>
											</div>
										</div>
									</div>
									<div class="panel-footer">
										<div class="row">
											<div class="col-md-offset-3 col-md-2">
												<button type="submit" class="btn btn-default btn-block" data-loading-text="<i class='fas fa-spinner fa-spin'></i> Processing">
													<i class="fas fa-plus-circle"></i> <?=translate('save')?>
												</button>
											</div>
										</div>
									</div>
									<?php echo form_close();?>
								</div>
							</div>

                        </div>
					</div>
				</div>
			</div>
	</div>
</div>
