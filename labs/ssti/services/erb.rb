# Renders the template on standard input with ERB. Run by render.py for the gift labels.
require 'erb'
require 'json'

context = JSON.parse(ENV['CONTEXT'] || '{}')
shop  = context['shop']
guest = context['guest']
party = context['party']

begin
  print ERB.new($stdin.read).result(binding)
rescue Exception => problem # rubocop:disable Lint/RescueException  (syntax errors are not StandardError)
  warn "#{problem.class}: #{problem.message}"
  exit 1
end
